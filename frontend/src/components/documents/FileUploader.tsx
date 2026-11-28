"use client";

import { Upload } from "lucide-react";
import { useCallback, useState } from "react";
import { cn } from "@/lib/utils";

interface FileUploaderProps {
  accept?: string;
  maxSizeMb?: number;
  value: File | null;
  onChange: (file: File | null) => void;
  disabled?: boolean;
}

export function FileUploader({
  accept,
  maxSizeMb = 25,
  value,
  onChange,
  disabled,
}: FileUploaderProps) {
  const [dragOver, setDragOver] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const validate = useCallback(
    (file: File) => {
      if (file.size > maxSizeMb * 1024 * 1024) {
        setError(`File must be under ${maxSizeMb} MB`);
        return false;
      }
      setError(null);
      return true;
    },
    [maxSizeMb]
  );

  const handleFiles = useCallback(
    (files: FileList | null) => {
      const file = files?.[0];
      if (!file) return;
      if (validate(file)) onChange(file);
    },
    [onChange, validate]
  );

  return (
    <div className="space-y-2">
      <div
        className={cn(
          "flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-6 py-10 text-center transition-colors",
          dragOver ? "border-antique-gold bg-antique-gold/5" : "border-border bg-warm-secondary/30",
          disabled && "pointer-events-none opacity-60"
        )}
        onDragOver={(e) => {
          e.preventDefault();
          setDragOver(true);
        }}
        onDragLeave={() => setDragOver(false)}
        onDrop={(e) => {
          e.preventDefault();
          setDragOver(false);
          handleFiles(e.dataTransfer.files);
        }}
      >
        <Upload className="mb-2 h-8 w-8 text-antique-gold" />
        <p className="text-sm text-heading">Drag and drop a file here</p>
        <p className="mt-1 text-xs text-muted">or choose from your device</p>
        <label className="mt-4">
          <span className="cursor-pointer rounded-md bg-antique-gold px-3 py-1.5 text-xs font-medium text-card hover:bg-antique-gold/90">
            Browse files
          </span>
          <input
            type="file"
            className="sr-only"
            accept={accept}
            disabled={disabled}
            onChange={(e) => handleFiles(e.target.files)}
          />
        </label>
      </div>
      {value ? (
        <p className="text-xs text-muted">
          Selected: <span className="text-heading">{value.name}</span>
        </p>
      ) : null}
      {error ? <p className="text-xs text-red-600">{error}</p> : null}
    </div>
  );
}