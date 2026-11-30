"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { toast } from "sonner";
import { FormDrawer } from "@/components/shared/FormDrawer";
import { MatterSelector } from "@/components/shared/MatterSelector";
import { FileUploader } from "@/components/documents/FileUploader";
import { uploadDocument } from "@/lib/api/documents";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Textarea } from "@/components/ui/textarea";
import { DOCUMENT_CATEGORIES } from "@/types/api";

interface DocumentUploadDrawerProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  defaultMatterId?: number | null;
}

export function DocumentUploadDrawer({
  open,
  onOpenChange,
  defaultMatterId,
}: DocumentUploadDrawerProps) {
  const queryClient = useQueryClient();
  const [title, setTitle] = useState("");
  const [description, setDescription] = useState("");
  const [category, setCategory] = useState<string>(DOCUMENT_CATEGORIES[0]);
  const [matterId, setMatterId] = useState<number | null>(defaultMatterId ?? null);
  const [file, setFile] = useState<File | null>(null);

  const mutation = useMutation({
    mutationFn: async () => {
      if (!file) throw new Error("Select a file");
      if (!title.trim()) throw new Error("Title is required");
      const form = new FormData();
      form.append("title", title.trim());
      form.append("category", category);
      form.append("file", file);
      if (description) form.append("description", description);
      if (matterId) form.append("matter_id", String(matterId));
      return uploadDocument(form);
    },
    onSuccess: () => {
      toast.success("Document uploaded");
      queryClient.invalidateQueries({ queryKey: ["documents"] });
      onOpenChange(false);
      setTitle("");
      setDescription("");
      setFile(null);
    },
    onError: (err: Error) => toast.error(err.message),
  });

  return (
    <FormDrawer
      open={open}
      onOpenChange={onOpenChange}
      title="Upload document"
      description="Store pleadings, evidence, and client files in the chamber repository."
      footer={
        <Button
          className="w-full"
          disabled={mutation.isPending}
          onClick={() => mutation.mutate()}
        >
          {mutation.isPending ? "Uploading…" : "Upload"}
        </Button>
      }
    >
      <div className="space-y-4">
        <FileUploader value={file} onChange={setFile} disabled={mutation.isPending} />
        <div className="space-y-2">
          <Label htmlFor="doc-title">Title</Label>
          <Input id="doc-title" value={title} onChange={(e) => setTitle(e.target.value)} />
        </div>
        <div className="space-y-2">
          <Label>Category</Label>
          <Select value={category} onValueChange={setCategory}>
            <SelectTrigger>
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {DOCUMENT_CATEGORIES.map((c) => (
                <SelectItem key={c} value={c} className="capitalize">
                  {c.replace(/_/g, " ")}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="space-y-2">
          <Label>Matter (optional)</Label>
          <MatterSelector value={matterId} onChange={setMatterId} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="doc-desc">Description</Label>
          <Textarea
            id="doc-desc"
            rows={3}
            value={description}
            onChange={(e) => setDescription(e.target.value)}
          />
        </div>
      </div>
    </FormDrawer>
  );
}