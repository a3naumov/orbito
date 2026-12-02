import { useState } from 'react';
import { notifications } from './navigation';
import { Popover, PopoverTrigger, Button, PopoverContent } from '@/shared/ui';
import { Bell } from 'lucide-react';
import { PersonAvatar } from '@/apps/workspace/shared/workspace-ui';
import { Link } from 'react-router';
import { routes } from '../../navigation';

export function Notifications() {
    const [read, setRead] = useState(false);
    const [tab, setTab] = useState<'all' | 'unread'>('all');
    const [open, setOpen] = useState(false);
    const visible = notifications.filter(
        (notification) => tab === 'all' || (!read && notification.unread),
    );

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button
                    variant="ghost"
                    className="icon-button utility-button"
                    size="icon-sm"
                    aria-label="Notifications"
                >
                    <Bell />
                    {!read && <span className="notification-dot" />}
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" className="workspace-popover notification-popover">
                <div className="notification-header">
                    <h2>Notifications</h2>
                    <button type="button" className="text-action" onClick={() => setRead(true)}>
                        Mark all as read
                    </button>
                </div>
                <div className="notification-tabs">
                    <button
                        type="button"
                        aria-pressed={tab === 'all'}
                        onClick={() => setTab('all')}
                    >
                        All
                    </button>
                    <button
                        type="button"
                        aria-pressed={tab === 'unread'}
                        onClick={() => setTab('unread')}
                    >
                        Unread ({read ? 0 : 2})
                    </button>
                </div>
                {visible.map((notification) => (
                    <div className="notification-item" key={notification.title}>
                        <PersonAvatar name={notification.person} />
                        <div className="notification-copy">
                            <strong>{notification.title}</strong>
                            {notification.person === 'Noah Park' ? (
                                <Link to={routes.task} onClick={() => setOpen(false)}>
                                    {notification.task}
                                </Link>
                            ) : (
                                <small>{notification.task}</small>
                            )}
                        </div>
                        <small>{notification.date}</small>
                        {!read && notification.unread && <span className="notification-item-dot" />}
                    </div>
                ))}
                {!visible.length && <p className="empty-state">No unread notifications</p>}
                <div className="notification-footer">
                    <button type="button" className="text-action" onClick={() => setTab('all')}>
                        View all notifications
                    </button>
                </div>
            </PopoverContent>
        </Popover>
    );
}
