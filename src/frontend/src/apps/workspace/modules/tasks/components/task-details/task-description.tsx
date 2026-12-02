import { description, criteria } from '../../demo';
import { Check } from 'lucide-react';

export function TaskDescription() {
    return (
        <>
            <p className="task-description-copy">{description}</p>
            <h3>Acceptance criteria</h3>
            <ul className="criteria-list">
                {criteria.map((item) => (
                    <li key={item}>
                        <span className="criteria-check">
                            <Check />
                        </span>
                        {item}
                    </li>
                ))}
            </ul>
        </>
    );
}
