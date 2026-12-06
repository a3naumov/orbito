import { ChevronRight, LoaderCircle } from 'lucide-react';
import { Link } from 'react-router';
import { userIdentity } from '@/apps/workspace/shared/current-user';
import type { CurrentUser } from '@/apps/workspace/shared/current-user';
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
    user: CurrentUser;
    signingOut: boolean;
    signOutFailed: boolean;
    onSignOut: () => void;
    onNavigate?: (() => void) | undefined;
}

export function AccountMenu({
    user,
    signingOut,
    signOutFailed,
    onSignOut,
    onNavigate,
}: AccountMenuProps) {
    const { name, initials, email } = userIdentity(user);
    const identity = (
        <>
            <span className="workspace-account-avatar" aria-hidden="true">
                <PersonAvatar name={initials} size="medium" tone="orange" />
            </span>
            <span className="workspace-account-identity">
                <strong title={name}>{name}</strong> <span title={email}>{email}</span>
            </span>
        </>
    );

    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger asChild>
                <button className="workspace-account-trigger" type="button">
                    {identity}
                    <ChevronRight aria-hidden="true" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent side="top" align="start" className="workspace-account-menu">
                <DropdownMenuLabel className="workspace-account-heading">
                    {identity}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                {accountMenuItems.map((item) => {
                    const { id, label, icon: Icon } = item;

                    if (item.id === 'profile') {
                        return (
                            <DropdownMenuItem key={id} asChild>
                                <Link to={item.to} onClick={onNavigate}>
                                    <Icon aria-hidden="true" />
                                    {label}
                                </Link>
                            </DropdownMenuItem>
                        );
                    }

                    return (
                        <DropdownMenuItem
                            key={id}
                            disabled={signingOut}
                            aria-busy={signingOut}
                            onSelect={(event) => {
                                event.preventDefault();
                                onSignOut();
                            }}
                        >
                            {signingOut ? (
                                <LoaderCircle
                                    className="motion-safe:animate-spin"
                                    aria-hidden="true"
                                />
                            ) : (
                                <Icon aria-hidden="true" />
                            )}
                            {signingOut ? item.pendingLabel : label}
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
