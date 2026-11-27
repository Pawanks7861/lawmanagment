"use client";

import { useQuery } from "@tanstack/react-query";
import { PageHeader } from "@/components/layout/PageHeader";
import { fetchPortalMessages } from "@/lib/api/portal";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export default function PortalMessagesPage() {
  const { data: messages } = useQuery({
    queryKey: ["portal-messages"],
    queryFn: fetchPortalMessages,
  });

  return (
    <div className="space-y-6">
      <PageHeader title="Messages" description="Secure messages with your advocate." />
      <div className="space-y-3">
        {(messages ?? []).map((msg) => (
          <Card key={msg.id}>
            <CardHeader>
              <CardTitle className="text-base">{msg.subject ?? "Message"}</CardTitle>
              <p className="text-xs text-muted">{msg.created_at}</p>
            </CardHeader>
            <CardContent className="text-sm whitespace-pre-wrap">{msg.body}</CardContent>
          </Card>
        ))}
      </div>
    </div>
  );
}