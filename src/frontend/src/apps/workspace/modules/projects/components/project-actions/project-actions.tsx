import { Archive, Ellipsis, Pencil } from 'lucide-react';
import { useRef } from 'react';
import { Link } from 'react-router';
import {
    Button,
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/shared/ui';
import { editProjectPath } from '../../routes';
import './styles.css';

interface ProjectActionsProps {
    id: string;
    name: string;
    listSearch: string;
    disabled: boolean;
    onArchive: (trigger: HTMLButtonElement | null) => void;
}

export function ProjectActions({ id, name, listSearch, disabled, onArchive }: ProjectActionsProps) {
    const trigger = useRef<HTMLButtonElement>(null);
    const openingArchive = useRef(false);

    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger asChild>
                <Button
                    ref={trigger}
                    className="project-actions-trigger"
                    aria-label={`Actions for ${name}`}
                    disabled={disabled}
                    size="icon-sm"
                    type="button"
                    variant="outline"
                >
                    <Ellipsis aria-hidden="true" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                className="project-actions-menu"
                align="end"
                onCloseAutoFocus={(event) => {
                    if (openingArchive.current) {
                        event.preventDefault();
                        openingArchive.current = false;
                        onArchive(trigger.current);
                    }
                }}
            >
                <DropdownMenuItem asChild>
                    <Link to={editProjectPath(id)} state={{ projectsSearch: listSearch }}>
                        <Pencil aria-hidden="true" />
                        Edit project
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    variant="destructive"
                    onSelect={() => {
                        openingArchive.current = true;
                    }}
                >
                    <Archive aria-hidden="true" />
                    Archive project
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
