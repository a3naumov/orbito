import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/shared/ui';
import { PersonAvatar } from '@/apps/workspace/shared/workspace-ui';
import { ChevronRight, UserRound, Settings, Keyboard, RefreshCw, LogOut } from 'lucide-react';
import { Link } from 'react-router';
import { routes } from '../../navigation';

export function AccountMenu({ onNavigate }: { onNavigate?: () => void }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button className="account-trigger" type="button" aria-label="Account">
                    <PersonAvatar name="Sofia Chen" size="medium" />
                    <span>
                        <strong>Sofia Chen</strong>
                        <small>Orbit Studio</small>
                    </span>
                    <ChevronRight />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                side="top"
                className="workspace-menu dark-popover account-menu"
            >
                <div className="account-menu-heading">
                    <PersonAvatar name="Sofia Chen" size="medium" />
                    <div>
                        <strong>Sofia Chen</strong>
                        <small>Orbit Studio</small>
                    </div>
                </div>
                <DropdownMenuItem asChild>
                    <Link to={routes.profile} onClick={onNavigate}>
                        <UserRound />
                        Profile
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Settings />
                    Preferences
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Keyboard />
                    Keyboard shortcuts
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <RefreshCw />
                    Switch workspace
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link to={routes.signIn} onClick={onNavigate}>
                        <LogOut />
                        Sign out
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
