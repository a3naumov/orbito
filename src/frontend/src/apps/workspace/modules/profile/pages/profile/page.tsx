import { ChevronRight } from 'lucide-react';
import { userIdentity } from '@/apps/workspace/shared/current-user';
import type { CurrentUser } from '@/apps/workspace/shared/current-user';
import { PersonAvatar } from '@/shared/ui';
import { NameForm } from '../../components';
import './styles.css';

export function ProfilePage({ user }: { user: CurrentUser }) {
    const { name, initials, email } = userIdentity(user);

    return (
        <>
            <nav className="profile-breadcrumb" aria-label="Breadcrumb">
                <span>Account</span>
                <ChevronRight aria-hidden="true" />
                <span aria-current="page">Profile</span>
            </nav>
            <div className="account-profile">
                <h1>Profile</h1>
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
        </>
    );
}
