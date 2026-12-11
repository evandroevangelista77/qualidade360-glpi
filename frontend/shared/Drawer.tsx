import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';

type Props = { open: boolean; title: string; color: string; onClose: () => void; children: ReactNode };

/** Gaveta lateral à direita. O foco, o Esc e o clique fora são do Radix. O portal sai do container: classes com prefixo. */
export function Drawer({ open, title, color, onClose, children }: Props) {
    return (
        <Dialog.Root open={open} onOpenChange={(next) => !next && onClose()}>
            <Dialog.Portal>
                <Dialog.Overlay className="q36-overlay" />
                <Dialog.Content className="q36-drawer" style={{ ['--c' as string]: color }} aria-describedby={undefined}>
                    <div className="q36-drawer-head">
                        <Dialog.Title className="q36-drawer-title">{title}</Dialog.Title>
                        <Dialog.Close className="q36-icon-btn" aria-label="Fechar"><X size={18} /></Dialog.Close>
                    </div>
                    <div className="q36-drawer-body">{children}</div>
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    );
}
