import { userIdentity } from '@/apps/workspace/shared/current-user';
import type { CurrentUser } from '@/apps/workspace/shared/current-user';
import { PersonAvatar } from '@/shared/ui';
import { NameForm } from '../../components';
import { profileTitle } from '../../routes';
import './styles.css';

export function ProfilePage({ user }: { user: CurrentUser }) {
    const { name, initials, email } = userIdentity(user);

    return (
        <div className="account-profile">
            <h1>{profileTitle}</h1>
            <div className="profile-identity">
                <span aria-hidden="true">
                    <PersonAvatar name={initials} size="large" tone="orange" />
                </span>
                <div>
                    <strong>{name}</strong>
                    <p>{email}</p>
                </div>
            </div>
            <div className="profile-details">
                <NameForm key={user.id} mode="profile" user={user} />
            </div>
        </div>
    );
}
