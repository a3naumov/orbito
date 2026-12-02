import { Progress } from '../progress';

export function Meter({ done, total }: { done: number; total: number }) {
    return (
        <span className="meter">
            <Progress value={(done / total) * 100} aria-label={`${done} of ${total} tasks done`} />
            <span>
                {done}/{total} done
            </span>
        </span>
    );
}
