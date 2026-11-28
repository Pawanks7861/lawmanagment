import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import type { ActivityItem } from "@/types/dashboard";

const dotColor: Record<ActivityItem["type"], string> = {
  document: "bg-antique-gold",
  task: "bg-emerald-500",
  client: "bg-premium-gold",
  fee: "bg-[#80796F]",
  hearing: "bg-hover-gold",
};

export function RecentActivities({ items }: { items: ActivityItem[] }) {
  return (
    <Card className="h-full">
      <CardHeader>
        <CardTitle className="text-base">Recent Activities</CardTitle>
      </CardHeader>
      <CardContent>
        <ul className="relative space-y-4 border-l border-border ml-2 pl-6">
          {items.map((item) => (
            <li key={item.id} className="relative">
              <span
                className={`absolute -left-[31px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-card ${dotColor[item.type]}`}
              />
              <p className="text-sm font-medium text-heading">{item.title}</p>
              <p className="text-xs text-muted">{item.description}</p>
              <p className="mt-0.5 text-[11px] text-muted">{item.time}</p>
            </li>
          ))}
        </ul>
      </CardContent>
    </Card>
  );
}