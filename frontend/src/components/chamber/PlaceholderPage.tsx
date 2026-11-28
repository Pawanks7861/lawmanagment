import { PageHeader } from "@/components/layout/PageHeader";
import { Card, CardContent } from "@/components/ui/card";

export function PlaceholderPage({
  title,
  description,
}: {
  title: string;
  description?: string;
}) {
  return (
  <>
    <PageHeader title={title} description={description} />
    <Card>
      <CardContent className="py-12 text-center text-sm text-muted">
        This module is coming soon. Navigation and chamber shell are ready for
        your next sprint.
      </CardContent>
    </Card>
  </>
  );
}