"use client";

import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from "recharts";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import type { CaseStatusSlice } from "@/types/dashboard";

export function CaseStatusChart({ data }: { data: CaseStatusSlice[] }) {
  const total = data.reduce((s, d) => s + d.value, 0);

  return (
    <Card className="h-full">
      <CardHeader>
        <CardTitle className="text-base">Case Status</CardTitle>
      </CardHeader>
      <CardContent>
        <div className="h-[220px] w-full">
          <ResponsiveContainer width="100%" height="100%">
            <PieChart>
              <Pie
                data={data}
                dataKey="value"
                nameKey="name"
                innerRadius={55}
                outerRadius={80}
                paddingAngle={3}
              >
                {data.map((entry) => (
                  <Cell key={entry.name} fill={entry.color} />
                ))}
              </Pie>
              <Tooltip
                formatter={(value) => {
                  const num = typeof value === "number" ? value : Number(value);
                  return [
                    num,
                    `${Math.round((num / total) * 100)}%`,
                  ];
                }}
              />
            </PieChart>
          </ResponsiveContainer>
        </div>
        <CaseStatusLegend data={data} />
      </CardContent>
    </Card>
  );
}

function CaseStatusLegend({ data }: { data: CaseStatusSlice[] }) {
  return (
    <div className="mt-2 flex flex-wrap justify-center gap-4">
      {data.map((d) => (
        <div key={d.name} className="flex items-center gap-2 text-xs text-muted">
          <span
            className="h-2.5 w-2.5 rounded-full"
            style={{ backgroundColor: d.color }}
          />
          {d.name} ({d.value})
        </div>
      ))}
    </div>
  );
}