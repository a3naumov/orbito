import { useState } from 'react';
import { PersonAvatar } from '@/apps/workspace/shared/workspace-ui';
import { Textarea, Button } from '@/shared/ui';
import { Bold, Italic, List, Link2, Paperclip } from 'lucide-react';

export function CommentBox({
    compact = false,
    onPost,
}: {
    compact?: boolean;
    onPost: (comment: string) => void;
}) {
    const [draft, setDraft] = useState('');
    return (
        <form
            className={`comment-box${compact ? ' comment-box-compact' : ''}`}
            onSubmit={(event) => {
                event.preventDefault();
                if (draft.trim()) {
                    onPost(draft.trim());
                    setDraft('');
                }
            }}
        >
            {!compact && <PersonAvatar name="Sofia Chen" />}
            <div className="comment-input">
                <Textarea
                    placeholder="Write a comment…"
                    aria-label="Write a comment"
                    value={draft}
                    rows={compact ? 3 : 2}
                    onChange={(event) => setDraft(event.currentTarget.value)}
                />
                <div className="comment-tools">
                    {!compact && (
                        <div>
                            {[Bold, Italic, List, Link2, Paperclip].map((Icon, index) => (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-xs"
                                    key={index}
                                    className="icon-button"
                                    aria-label={
                                        ['Bold', 'Italic', 'List', 'Link', 'Attach file'][index]
                                    }
                                >
                                    <Icon />
                                </Button>
                            ))}
                        </div>
                    )}
                    <Button type="submit" size="sm" disabled={!draft.trim()}>
                        {compact ? 'Send' : 'Post comment'}
                    </Button>
                </div>
            </div>
        </form>
    );
}
