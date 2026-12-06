import { ChevronRight, LoaderCircle } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
    PersonAvatar,
} from '@/shared/ui';
import { accountMenuItems } from './account-menu-items';
import './styles.css';

interface AccountMenuProps {
    email: string;
    signingOut: boolean;
    signOutFailed: boolean;
    onSignOut: () => void;
}

export function AccountMenu({ email, signingOut, signOutFailed, onSignOut }: AccountMenuProps) {
    const actions = { 'sign-out': { pending: signingOut, run: onSignOut } };

    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger asChild>
                <button className="workspace-account-trigger" type="button">
                    <span aria-hidden="true">
                        <PersonAvatar name={email} size="medium" />
                    </span>
                    <strong title={email}>{email}</strong>
                    <ChevronRight aria-hidden="true" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent side="top" align="start" className="workspace-account-menu">
                <DropdownMenuLabel className="workspace-account-heading">
                    <span aria-hidden="true">
                        <PersonAvatar name={email} size="medium" />
                    </span>
                    <strong>{email}</strong>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                {accountMenuItems.map(({ id, label, pendingLabel, icon: Icon }) => {
                    const { pending, run } = actions[id];

                    return (
                        <DropdownMenuItem
                            key={id}
                            disabled={pending}
                            aria-busy={pending}
                            onSelect={(event) => {
                                event.preventDefault();
                                run();
                            }}
                        >
                            {pending ? (
                                <LoaderCircle
                                    className="motion-safe:animate-spin"
                                    aria-hidden="true"
                                />
                            ) : (
                                <Icon aria-hidden="true" />
                            )}
                            {pending ? pendingLabel : label}
                        </DropdownMenuItem>
                    );
                })}
                {signOutFailed && (
                    <p className="workspace-account-error" role="alert">
                        We could not sign you out. Try again.
                    </p>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
