import {
    DropdownMenu,
    DropdownMenuTrigger,
    Button,
    DropdownMenuContent,
    DropdownMenuItem,
} from '@/shared/ui';
import { CircleHelp, BookOpen, History, MessageSquarePlus } from 'lucide-react';

export function HelpMenu() {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    className="icon-button utility-button"
                    aria-label="Help"
                >
                    <CircleHelp />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="workspace-menu">
                <div className="menu-title">Help</div>
                <DropdownMenuItem>
                    <BookOpen />
                    Help center
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <History />
                    What’s new
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <MessageSquarePlus />
                    Send feedback
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
