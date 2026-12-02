import type { ReactNode } from 'react';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/shared/ui';
import { taskViews } from './options';

export function TaskTabs({
    view,
    onChange,
    counts,
    children,
}: {
    view: string;
    onChange: (value: string) => void;
    counts: readonly number[];
    children: ReactNode;
}) {
    return (
        <Tabs className="view-tabs" value={view} onValueChange={onChange}>
            <TabsList variant="line" className="workspace-tabs" aria-label="Task views">
                {taskViews.map((name, index) => (
                    <TabsTrigger value={name} key={name}>
                        {name}
                        <span>{counts[index]}</span>
                    </TabsTrigger>
                ))}
            </TabsList>
            <TabsContent value={view}>{children}</TabsContent>
        </Tabs>
    );
}
