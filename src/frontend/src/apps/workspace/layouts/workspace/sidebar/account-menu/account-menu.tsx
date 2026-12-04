import { ChevronRight, LoaderCircle, LogOut } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
    PersonAvatar,
} from '@/shared/ui';
import './styles.css';

interface AccountMenuProps {
    email: string;
    signingOut: boolean;
    signOutFailed: boolean;
    onSignOut: () => void;
}

export function AccountMenu({ email, signingOut, signOutFailed, onSignOut }: AccountMenuProps) {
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
                <DropdownMenuItem
                    disabled={signingOut}
                    aria-busy={signingOut}
                    onSelect={(event) => {
                        event.preventDefault();
                        onSignOut();
                    }}
                >
                    {signingOut ? (
                        <LoaderCircle className="motion-safe:animate-spin" aria-hidden="true" />
                    ) : (
                        <LogOut aria-hidden="true" />
                    )}
                    {signingOut ? 'Signing out…' : 'Sign out'}
                </DropdownMenuItem>
                {signOutFailed && (
                    <p className="workspace-account-error" role="alert">
                        We could not sign you out. Try again.
                    </p>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
