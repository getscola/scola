export const MAX_FILES_PER_UPLOAD = 5;
export const MAX_FILE_SIZE_BYTES = 10 * 1024 * 1024; // 10 MB

export const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'md', 'png', 'jpg', 'jpeg', 'zip'] as const;

export const ACCEPT_ATTRIBUTE = ALLOWED_EXTENSIONS.map((ext) => `.${ext}`).join(',');

export function getFileExtension(filename: string): string {
    const parts = filename.split('.');
    return parts.length > 1 ? parts.pop()!.toLowerCase() : '';
}

export function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export interface FileValidationResult {
    valid: File[];
    errors: string[];
}

export function validateSubmissionFiles(files: File[], existingCount = 0): FileValidationResult {
    const errors: string[] = [];
    const valid: File[] = [];

    const total = existingCount + files.length;
    if (total > MAX_FILES_PER_UPLOAD) {
        errors.push(`You may upload at most ${MAX_FILES_PER_UPLOAD} files per submission.`);
    }

    const allowedSet = new Set<string>(ALLOWED_EXTENSIONS);
    const remainingSlots = Math.max(0, MAX_FILES_PER_UPLOAD - existingCount);

    for (const file of files) {
        const ext = getFileExtension(file.name);
        if (!allowedSet.has(ext)) {
            errors.push(`"${file.name}" is not a supported format. Allowed: PDF, Word, PowerPoint, Excel, TXT, MD, PNG, JPG, ZIP.`);
            continue;
        }
        if (file.size > MAX_FILE_SIZE_BYTES) {
            errors.push(`"${file.name}" exceeds the 10 MB file size limit.`);
            continue;
        }
        if (valid.length < remainingSlots) {
            valid.push(file);
        }
    }

    return { valid, errors };
}
