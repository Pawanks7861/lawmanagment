"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { Scale } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { z } from "zod";
import { fetchMe, login } from "@/lib/api/auth";
import { challengeTwoFactor } from "@/lib/api/two-factor";
import {
  clientPortalHome,
  isClientPortalUser,
  isPlatformAdmin,
  platformAdminHome,
} from "@/lib/auth/roles";
import { ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

const loginSchema = z.object({
  email: z.string().email("Enter a valid email"),
  password: z.string().min(1, "Password is required"),
});

type LoginForm = z.infer<typeof loginSchema>;

export default function LoginPage() {
  const router = useRouter();
  const [twoFactorStep, setTwoFactorStep] = useState(false);
  const [otpCode, setOtpCode] = useState("");
  const [recoveryCode, setRecoveryCode] = useState("");
  const [useRecovery, setUseRecovery] = useState(false);
  const [challengeSubmitting, setChallengeSubmitting] = useState(false);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<LoginForm>({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      email: "",
      password: "",
    },
  });

  const completeSignIn = async (enrollmentRequired?: boolean) => {
    const me = await fetchMe();
    if (enrollmentRequired) {
      toast.warning(
        "Your chamber requires two-factor authentication. Enable it in Settings → Security.",
        { duration: 8000 }
      );
    } else {
      toast.success("Welcome back");
    }
    if (isPlatformAdmin(me.user)) {
      router.push(platformAdminHome());
    } else if (isClientPortalUser(me.roles)) {
      router.push(clientPortalHome());
    } else {
      router.push("/dashboard");
    }
    router.refresh();
  };

  const onSubmit = async (data: LoginForm) => {
    try {
      const result = await login(data);
      if (result.two_factor_required) {
        setTwoFactorStep(true);
        toast.message("Enter your authenticator or recovery code.");
        return;
      }
      await completeSignIn(result.two_factor_enrollment_required);
    } catch (error) {
      if (error instanceof ApiError && error.errors?.email) {
        toast.error(error.errors.email[0]);
        return;
      }
      if (error instanceof ApiError) {
        toast.error(error.message);
        return;
      }
      toast.error("Login failed. Is the API running on port 8000?");
    }
  };

  const onChallenge = async () => {
    setChallengeSubmitting(true);
    try {
      await challengeTwoFactor(
        useRecovery
          ? { recovery_code: recoveryCode.trim() }
          : { code: otpCode.trim() }
      );
      await completeSignIn();
    } catch (error) {
      if (error instanceof ApiError && error.errors?.code) {
        toast.error(error.errors.code[0]);
      } else if (error instanceof ApiError) {
        toast.error(error.message);
      } else {
        toast.error("Verification failed.");
      }
    } finally {
      setChallengeSubmitting(false);
    }
  };

  return (
    <div className="flex min-h-screen flex-col items-center justify-center p-6">
      <div className="mb-8 text-center">
        <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-antique-gold/15 ring-1 ring-antique-gold/40">
          <Scale className="h-7 w-7 text-antique-gold" />
        </div>
        <h1 className="font-serif text-3xl font-semibold text-heading">
          Advocate Suite
        </h1>
        <p className="mt-1 text-sm text-muted">Practice • Manage • Grow</p>
      </div>

      <Card className="w-full max-w-md border-border shadow-md">
        <CardHeader className="text-center">
          <CardTitle className="font-serif text-xl">
            {twoFactorStep ? "Two-factor verification" : "Sign in to your chamber"}
          </CardTitle>
          <CardDescription>
            {twoFactorStep
              ? "Authenticator app or single-use recovery code"
              : "Secure SPA session via Laravel Sanctum"}
          </CardDescription>
        </CardHeader>
        <CardContent>
          {twoFactorStep ? (
            <div className="space-y-4">
              {!useRecovery ? (
                <div className="space-y-2">
                  <Label htmlFor="otp">Authenticator code</Label>
                  <Input
                    id="otp"
                    inputMode="numeric"
                    autoComplete="one-time-code"
                    maxLength={6}
                    value={otpCode}
                    onChange={(e) => setOtpCode(e.target.value.replace(/\D/g, ""))}
                  />
                </div>
              ) : (
                <div className="space-y-2">
                  <Label htmlFor="recovery">Recovery code</Label>
                  <Input
                    id="recovery"
                    autoComplete="off"
                    value={recoveryCode}
                    onChange={(e) => setRecoveryCode(e.target.value)}
                  />
                </div>
              )}
              <Button
                type="button"
                className="w-full"
                disabled={
                  challengeSubmitting ||
                  (!useRecovery && otpCode.length < 6) ||
                  (useRecovery && !recoveryCode.trim())
                }
                onClick={onChallenge}
              >
                {challengeSubmitting ? "Verifying…" : "Continue"}
              </Button>
              <button
                type="button"
                className="w-full text-center text-xs text-antique-gold hover:underline"
                onClick={() => {
                  setUseRecovery(!useRecovery);
                  setOtpCode("");
                  setRecoveryCode("");
                }}
              >
                {useRecovery ? "Use authenticator code instead" : "Use a recovery code"}
              </button>
            </div>
          ) : (
            <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
              <div className="space-y-2">
                <Label htmlFor="email">Email</Label>
                <Input
                  id="email"
                  type="email"
                  autoComplete="email"
                  placeholder="ravi@advocatesuite.test"
                  {...register("email")}
                />
                {errors.email ? (
                  <p className="text-xs text-red-600">{errors.email.message}</p>
                ) : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="password">Password</Label>
                <Input
                  id="password"
                  type="password"
                  autoComplete="current-password"
                  {...register("password")}
                />
                {errors.password ? (
                  <p className="text-xs text-red-600">{errors.password.message}</p>
                ) : null}
              </div>
              <Button type="submit" className="w-full" disabled={isSubmitting}>
                {isSubmitting ? "Signing in…" : "Sign in"}
              </Button>
            </form>
          )}
          {!twoFactorStep ? (
            <p className="mt-6 rounded-lg bg-warm-secondary px-3 py-2 text-center text-xs text-muted">
              Demo: <span className="text-heading">ravi@advocatesuite.test</span> /{" "}
              <span className="text-heading">Password@123</span>
            </p>
          ) : null}
        </CardContent>
      </Card>

      <p className="mt-6 text-xs text-muted">
        <Link href="/dashboard" className="text-antique-gold hover:underline">
          Continue to dashboard
        </Link>{" "}
        (requires sign-in)
      </p>
    </div>
  );
}