import * as Radix from '@radix-ui/react-select';
import { Check, ChevronDown } from 'lucide-react';

type Props = { label: string; value: string; options: { value: string; label: string }[]; onChange: (value: string) => void };

export function Select({ label, value, options, onChange }: Props) {
    return (
        <div className="q36-field">
            <span className="q36-field-label">{label}</span>
            <Radix.Root value={value} onValueChange={onChange}>
                <Radix.Trigger className="q36-select" aria-label={label}>
                    <Radix.Value />
                    <Radix.Icon><ChevronDown size={15} /></Radix.Icon>
                </Radix.Trigger>
                <Radix.Portal>
                    <Radix.Content className="q36-select-list" position="popper" sideOffset={4}>
                        <Radix.Viewport>
                            {options.map((o) => (
                                <Radix.Item key={o.value} value={o.value} className="q36-select-item">
                                    <Radix.ItemText>{o.label}</Radix.ItemText>
                                    <Radix.ItemIndicator><Check size={14} /></Radix.ItemIndicator>
                                </Radix.Item>
                            ))}
                        </Radix.Viewport>
                    </Radix.Content>
                </Radix.Portal>
            </Radix.Root>
        </div>
    );
}
