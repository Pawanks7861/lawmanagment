"use client";

import {
  Bar,
  BarChart,
  CartesianGrid,
  Legend,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import type { FeesMonthPoint } from "@/types/dashboard";

export function FeesSummaryChart({ data }: { data: FeesMonthPoint[] }) {
  return (
    <Card className="h-full">
      <CardHeader>
        <CardTitle className="text-base">Fees Summary</CardTitle>
      </CardHeader>
      <CardContent>
        <div className="h-[240px] w-full">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart data={data} margin={{ top: 8, right: 8, left: -20, bottom: 0 }}>
              <CartesianGrid strokeDasharray="3 3" stroke="#E8E0D5" vertical={false} />
              <XAxis dataKey="month" tick={{ fontSize: 12, fill: "#80796F" }} />
              <YAxis
                tick={{ fontSize: 11, fill: "#80796F" }}
                tickFormatter={(v) => `₹${(v as number) / 1000}k`}
              />
              <Tooltip
                formatter={(value) => {
                  const num = typeof value === "number" ? value : Number(value);
                  return new Intl.NumberFormat("en-IN", {
                    style: "currency",
                    currency: "INR",
                    maximumFractionDigits: 0,
                  }).format(num);
                }}
              />
              <Legend />
              <Bar dataKey="billed" name="Billed" fill="#D7AE6A" radius={[4, 4, 0, 0]} />
              <Bar
                dataKey="collected"
                name="Collected"
                fill="#B58A49"
                radius={[4, 4, 0, 0]}
              />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </CardContent>
    </Card>
  );
}