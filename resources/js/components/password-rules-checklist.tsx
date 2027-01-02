import { Check, Circle } from 'lucide-react';

interface PasswordRulesChecklistProps {
    password: string;
}

export function PasswordRulesChecklist({ password }: PasswordRulesChecklistProps) {
    const hasValue = password.length > 0;
    const rules = [
        { label: 'At least 8 characters', met: password.length >= 8 },
        { label: 'At least 1 letter', met: /[A-Za-z]/.test(password) },
        { label: 'At least 1 number', met: /\d/.test(password) },
    ];

    return (
        <ul aria-label="Password requirements" className="mt-1 flex flex-col gap-1">
            {rules.map((rule) => (
                <li
                    key={rule.label}
                    className={`flex items-center gap-1.5 text-[11px] leading-4 ${
                        rule.met ? 'font-medium text-[#26634e]' : hasValue ? 'text-[#7A2020]' : 'text-[#486581]'
                    }`}
                >
                    {rule.met ? (
                        <Check className="size-3 shrink-0" aria-hidden="true" />
                    ) : (
                        <Circle className="size-2.5 shrink-0" aria-hidden="true" />
                    )}
                    <span>{rule.label}</span>
                </li>
            ))}
        </ul>
    );
}
