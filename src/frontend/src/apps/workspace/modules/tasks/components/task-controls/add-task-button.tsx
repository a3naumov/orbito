import { Button } from '@/shared/ui';
import { Plus } from 'lucide-react';

export function AddTaskButton({ onClick }: { onClick: () => void }) {
    return (
        <Button className="primary-action" onClick={onClick}>
            <Plus />
            New task
        </Button>
    );
}
