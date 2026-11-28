import { MatterDetailView } from "@/components/matters/MatterDetailView";

export default async function MatterDetailPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const { id } = await params;
  return <MatterDetailView matterId={id} />;
}