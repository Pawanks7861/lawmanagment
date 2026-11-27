"use client";

import { ShieldCheck, ShieldOff } from "lucide-react";
import { useCallback, useEffect, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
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
import { ApiError } from "@/lib/api/client";
import {
  confirmTwoFactorSetup,
  disableTwoFactor,
  fetchTwoFactorStatus,
  regenerateRecoveryCodes,
  startTwoFactorSetup,
  type TwoFactorSetupResponse,
} from "@/lib/api/two-factor";

export default function SecuritySettingsPage() {
  const [status, setStatus] = useState<{
    enabled: boolean;
    has_pending_setup: boolean;
  } | null>(null);
  const [setup, setSetup] = useState<TwoFactorSetupResponse | null>(null);
  const [confirmCode, setConfirmCode] = useState("");
  const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
  const [disablePassword, setDisablePassword] = useState("");
  const [regenPassword, setRegenPassword] = useState("");
  const [loading, setLoading] = useState(false);

  const loadStatus = useCallback(async () => {
    try {
      const data = await fetchTwoFactorStatus();
      setStatus({
        enabled: data.enabled,
        has_pending_setup: data.has_pending_setup,
      });
    } catch {
      toast.error("Could not load two-factor status.");
    }
  }, []);

  useEffect(() => {
    void loadStatus();
  }, [loadStatus]);

  const handleBeginSetup = async () => {
    setLoading(true);
    try {
      const data = await startTwoFactorSetup();
      setSetup(data);
      setRecoveryCodes(null);
      await loadStatus();
    } catch (error) {
      toast.error(error instanceof ApiError ? error.message : "Setup failed.");
    } finally {
      setLoading(false);
    }
  };

  const handleConfirm = async () => {
    setLoading(true);
    try {
      const result = await confirmTwoFactorSetup(confirmCode.trim());
      setRecoveryCodes(result.recovery_codes);
      setSetup(null);
      setConfirmCode("");
      toast.success("Two-factor authentication enabled.");
      await loadStatus();
    } catch (error) {
      if (error instanceof ApiError && error.errors?.code) {
        toast.error(error.errors.code[0]);
      } else {
        toast.error(error instanceof ApiError ? error.message : "Invalid code.");
      }
    } finally {
      setLoading(false);
    }
  };

  const handleDisable = async () => {
    setLoading(true);
    try {
      await disableTwoFactor({ password: disablePassword });
      setDisablePassword("");
      setSetup(null);
      setRecoveryCodes(null);
      toast.success("Two-factor authentication disabled.");
      await loadStatus();
    } catch (error) {
      toast.error(error instanceof ApiError ? error.message : "Could not disable 2FA.");
    } finally {
      setLoading(false);
    }
  };

  const handleRegenerate = async () => {
    setLoading(true);
    try {
      const result = await regenerateRecoveryCodes(regenPassword);
      setRecoveryCodes(result.recovery_codes);
      setRegenPassword("");
      toast.success("New recovery codes generated.");
    } catch (error) {
      toast.error(error instanceof ApiError ? error.message : "Could not regenerate codes.");
    } finally {
      setLoading(false);
    }
  };

  const enabled = status?.enabled ?? false;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Security"
        description="Authenticator app two-factor authentication and recovery codes."
      />

      <Card className="border-border">
        <CardHeader>
          <CardTitle className="flex items-center gap-2 font-serif text-lg">
            {enabled ? (
              <ShieldCheck className="h-5 w-5 text-antique-gold" />
            ) : (
              <ShieldOff className="h-5 w-5 text-muted" />
            )}
            Two-factor authentication
          </CardTitle>
          <CardDescription>
            {enabled
              ? "Your account requires an authenticator code when signing in."
              : "Add a second step with Google Authenticator, Authy, or similar apps."}
          </CardDescription>
        </CardHeader>
        <CardContent className="space-y-6">
          {!enabled && !setup ? (
            <Button
              type="button"
              onClick={handleBeginSetup}
              disabled={loading}
              className="bg-antique-gold text-heading hover:bg-antique-gold/90"
            >
              Enable two-factor
            </Button>
          ) : null}

          {setup ? (
            <div className="space-y-4 rounded-lg border border-border bg-warm-secondary/40 p-4">
              <p className="text-sm text-muted">
                Scan this QR code, then enter the 6-digit code to confirm.
              </p>
              <div
                className="mx-auto w-fit rounded-lg bg-white p-3 ring-1 ring-antique-gold/30"
                dangerouslySetInnerHTML={{ __html: setup.qr_code_svg }}
              />
              <p className="text-center font-mono text-xs text-heading">
                Manual key: {setup.secret}
              </p>
              <div className="space-y-2">
                <Label htmlFor="confirm-code">Authenticator code</Label>
                <Input
                  id="confirm-code"
                  inputMode="numeric"
                  autoComplete="one-time-code"
                  maxLength={6}
                  value={confirmCode}
                  onChange={(e) => setConfirmCode(e.target.value.replace(/\D/g, ""))}
                />
              </div>
              <Button type="button" onClick={handleConfirm} disabled={loading || confirmCode.length < 6}>
                Confirm and enable
              </Button>
            </div>
          ) : null}

          {recoveryCodes ? (
            <div className="space-y-3 rounded-lg border border-antique-gold/40 bg-antique-gold/10 p-4">
              <p className="text-sm font-medium text-heading">
                Save these recovery codes — shown only once
              </p>
              <ul className="grid gap-2 font-mono text-sm sm:grid-cols-2">
                {recoveryCodes.map((code) => (
                  <li key={code} className="rounded bg-white/80 px-2 py-1 text-heading">
                    {code}
                  </li>
                ))}
              </ul>
            </div>
          ) : null}

          {enabled ? (
            <div className="space-y-6 border-t border-border pt-6">
              <div className="space-y-2">
                <Label htmlFor="regen-password">Regenerate recovery codes</Label>
                <Input
                  id="regen-password"
                  type="password"
                  autoComplete="current-password"
                  value={regenPassword}
                  onChange={(e) => setRegenPassword(e.target.value)}
                />
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  disabled={loading || !regenPassword}
                  onClick={handleRegenerate}
                >
                  Generate new recovery codes
                </Button>
              </div>
              <div className="space-y-2">
                <Label htmlFor="disable-password">Disable two-factor</Label>
                <Input
                  id="disable-password"
                  type="password"
                  autoComplete="current-password"
                  value={disablePassword}
                  onChange={(e) => setDisablePassword(e.target.value)}
                />
                <Button
                  type="button"
                  variant="destructive"
                  size="sm"
                  disabled={loading || !disablePassword}
                  onClick={handleDisable}
                >
                  Disable two-factor
                </Button>
              </div>
            </div>
          ) : null}
        </CardContent>
      </Card>
    </div>
  );
}