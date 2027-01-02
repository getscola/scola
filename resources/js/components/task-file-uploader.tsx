import { ACCEPT_ATTRIBUTE, formatBytes, MAX_FILES_PER_UPLOAD, validateSubmissionFiles } from '@/lib/submissions';
import { AlertCircle, FileText, LoaderCircle, UploadCloud, X } from 'lucide-react';
import { type ChangeEvent, type DragEvent, useRef, useState } from 'react';

interface TaskFileUploaderProps {
    onUpload: (files: File[]) => void;
    processing?: boolean;
    serverErrors?: string[];
}

export function TaskFileUploader({ onUpload, processing = false, serverErrors = [] }: TaskFileUploaderProps) {
    const inputRef = useRef<HTMLInputElement>(null);
    const [selectedFiles, setSelectedFiles] = useState<File[]>([]);
    const [clientErrors, setClientErrors] = useState<string[]>([]);
    const [isDragging, setIsDragging] = useState(false);

    const allErrors = [...clientErrors, ...serverErrors];

    const addFiles = (incoming: File[]) => {
        if (incoming.length === 0) return;
        const { valid, errors } = validateSubmissionFiles(incoming, selectedFiles.length);
        setClientErrors(errors);
        if (valid.length > 0) {
            setSelectedFiles((prev) => [...prev, ...valid]);
        }
    };

    const handleChange = (e: ChangeEvent<HTMLInputElement>) => {
        const files = e.target.files ? Array.from(e.target.files) : [];
        addFiles(files);
        e.target.value = '';
    };

    const handleDrop = (e: DragEvent<HTMLDivElement>) => {
        e.preventDefault();
        setIsDragging(false);
        const files = e.dataTransfer.files ? Array.from(e.dataTransfer.files) : [];
        addFiles(files);
    };

    const handleRemove = (index: number) => {
        setSelectedFiles((prev) => prev.filter((_, i) => i !== index));
        setClientErrors([]);
    };

    const handleSubmit = () => {
        if (selectedFiles.length === 0) {
            setClientErrors(['Please select at least one file to upload.']);
            return;
        }
        onUpload(selectedFiles);
        setSelectedFiles([]);
        setClientErrors([]);
    };

    return (
        <div className="flex flex-col gap-3">
            <div
                onDragOver={(e) => {
                    e.preventDefault();
                    setIsDragging(true);
                }}
                onDragLeave={() => setIsDragging(false)}
                onDrop={handleDrop}
                className={`flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed px-4 py-6 text-center transition-colors ${
                    isDragging ? 'border-[#102A43] bg-[#E3ECF6]/60' : 'border-[#BCCCDC] bg-[#F7FAFC]'
                }`}
            >
                <div className="flex size-10 items-center justify-center rounded-lg border border-[#BCCCDC] bg-white text-[#102A43]">
                    <UploadCloud className="size-5" aria-hidden="true" />
                </div>
                <div>
                    <p className="text-[13px] font-medium text-[#102A43]">Drag and drop files here, or browse</p>
                    <p className="mt-0.5 text-[11px] text-[#486581]">
                        Up to {MAX_FILES_PER_UPLOAD} files · 10 MB max per file · PDF, Word, PPT, Excel, TXT, MD, PNG, JPG, ZIP
                    </p>
                </div>
                <input
                    ref={inputRef}
                    type="file"
                    multiple
                    accept={ACCEPT_ATTRIBUTE}
                    onChange={handleChange}
                    aria-label="Choose submission files"
                    className="sr-only"
                />
                <button
                    type="button"
                    onClick={() => inputRef.current?.click()}
                    className="mt-1 inline-flex min-h-[40px] cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[12px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]"
                >
                    Select Files
                </button>
            </div>

            {allErrors.length > 0 && (
                <div
                    role="alert"
                    className="flex items-start gap-2.5 rounded-lg border border-[#D9B8B8] bg-[#FDF2F2] px-3 py-2.5 text-[12px] text-[#7A2020]"
                >
                    <AlertCircle className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <ul className="flex flex-col gap-1">
                        {allErrors.map((err, i) => (
                            <li key={`${err}-${i}`}>{err}</li>
                        ))}
                    </ul>
                </div>
            )}

            {selectedFiles.length > 0 && (
                <div className="flex flex-col gap-2">
                    <p className="text-[12px] font-medium text-[#486581]">
                        Selected ({selectedFiles.length}/{MAX_FILES_PER_UPLOAD})
                    </p>
                    <ul className="flex flex-col gap-2">
                        {selectedFiles.map((file, idx) => (
                            <li
                                key={`${file.name}-${idx}`}
                                className="flex items-center justify-between gap-2 rounded-lg border border-[#E3ECF6] bg-white px-3 py-2"
                            >
                                <div className="flex min-w-0 items-center gap-2">
                                    <FileText className="size-4 shrink-0 text-[#7899B5]" aria-hidden="true" />
                                    <div className="min-w-0">
                                        <p className="truncate text-[13px] font-medium text-[#102A43]">{file.name}</p>
                                        <p className="text-[11px] text-[#7899B5]">{formatBytes(file.size)}</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    aria-label={`Remove ${file.name}`}
                                    onClick={() => handleRemove(idx)}
                                    className="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-md text-[#486581] hover:bg-[#FDF2F2] hover:text-[#9B2C2C]"
                                >
                                    <X className="size-4" />
                                </button>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div className="flex justify-end">
                <button
                    type="button"
                    onClick={handleSubmit}
                    disabled={processing}
                    className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50 sm:min-h-[40px] sm:w-auto"
                >
                    {processing && <LoaderCircle className="size-4 animate-spin" />}
                    <span>Upload Submission</span>
                </button>
            </div>
        </div>
    );
}
