import { validateSubmissionFiles } from '@/lib/submissions';
import TaskShow, { type TaskDetailProps } from '@/pages/tasks/show';
import { fireEvent, render, screen } from '@testing-library/react';
import { type ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href, ...props }: { children: ReactNode; href: string }) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: {
        post: vi.fn(),
    },
    usePage: () => ({
        url: '/groups/capstone-4b/tasks/tsk-101',
        props: {
            auth: {
                user: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
            },
            errors: {},
        },
    }),
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const BASE_PROPS: TaskDetailProps = {
    group: { public_id: 'capstone-4b', name: 'Capstone Group 4B', leader_user_id: 9 },
    project: { public_id: 'prj-1', title: 'Milestone 1: Architecture', status: 'active' },
    task: {
        public_id: 'tsk-101',
        title: 'Write API Validation Spec',
        description: 'Document all request validation rules and error payloads.',
        priority: 'high',
        status: 'in_progress',
        due_at: '2026-12-30T00:00:00Z',
        role: { id: 2, name: 'Backend' },
        assignee: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
        reviewer: { id: 3, name: 'M. Santos', email: 'm.santos@university.edu' },
    },
    submissions: [
        {
            public_id: 'sub-2',
            version: 2,
            original_name: 'api-spec-v2.pdf',
            mime_type: 'application/pdf',
            size_bytes: 512000,
            uploader: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
            created_at: '2026-12-29T10:00:00Z',
        },
        {
            public_id: 'sub-1',
            version: 1,
            original_name: 'api-spec-v1.pdf',
            mime_type: 'application/pdf',
            size_bytes: 256000,
            uploader: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
            created_at: '2026-12-28T09:00:00Z',
        },
    ],
    is_read_only_viewer: false,
};

function makeFile(name: string, sizeBytes: number, type = 'application/pdf'): File {
    return new File([new Uint8Array(sizeBytes)], name, { type });
}

describe('SCOLA Issue #12 Task Details & Versioned File Upload', () => {
    it('enforces max 5 files, 10 MB per file, and allowed formats', () => {
        const sixFiles = Array.from({ length: 6 }, (_, i) => makeFile(`doc-${i}.pdf`, 1024));
        const overCount = validateSubmissionFiles(sixFiles);
        expect(overCount.valid).toHaveLength(5);
        expect(overCount.errors.some((e) => /at most 5 files/i.test(e))).toBe(true);

        const oversized = validateSubmissionFiles([makeFile('big.pdf', 11 * 1024 * 1024)]);
        expect(oversized.valid).toHaveLength(0);
        expect(oversized.errors.some((e) => /10 MB/i.test(e))).toBe(true);

        const badFormat = validateSubmissionFiles([makeFile('malware.exe', 1024, 'application/octet-stream')]);
        expect(badFormat.valid).toHaveLength(0);
        expect(badFormat.errors.some((e) => /not a supported format/i.test(e))).toBe(true);

        const valid = validateSubmissionFiles([makeFile('notes.md', 512, 'text/markdown'), makeFile('diagram.png', 2048, 'image/png')]);
        expect(valid.valid).toHaveLength(2);
        expect(valid.errors).toHaveLength(0);
    });

    it('renders description, status, deadline, and versioned submission history with authorized download links', () => {
        render(<TaskShow {...BASE_PROPS} />);

        expect(screen.getByRole('heading', { name: 'Write API Validation Spec' })).toBeInTheDocument();
        expect(screen.getByText('Document all request validation rules and error payloads.')).toBeInTheDocument();
        expect(screen.getByText('In Progress')).toBeInTheDocument();
        expect(screen.getByText('v2')).toBeInTheDocument();
        expect(screen.getByText('v1')).toBeInTheDocument();

        const downloadLinks = screen.getAllByRole('link', { name: /download/i });
        expect(downloadLinks[0]).toHaveAttribute('href', '/groups/capstone-4b/submissions/sub-2/download');
        expect(downloadLinks[1]).toHaveAttribute('href', '/groups/capstone-4b/submissions/sub-1/download');
    });

    it('shows inline validation error when uploading unsupported format and hides uploader in read-only mode', () => {
        const { rerender } = render(<TaskShow {...BASE_PROPS} />);

        const input = screen.getByLabelText(/choose submission files/i) as HTMLInputElement;
        fireEvent.change(input, { target: { files: [makeFile('script.exe', 500, 'application/octet-stream')] } });
        expect(screen.getByRole('alert')).toHaveTextContent(/not a supported format/i);

        rerender(<TaskShow {...BASE_PROPS} is_read_only_viewer />);
        expect(screen.queryByRole('button', { name: /upload submission/i })).not.toBeInTheDocument();
        expect(screen.getByText(/Read-Only View/i)).toBeInTheDocument();
    });
});
