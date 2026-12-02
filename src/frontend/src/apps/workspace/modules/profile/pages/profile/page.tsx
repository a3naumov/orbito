import {
    PageHeader,
    Panel,
    PersonAvatar,
    PanelHeading,
    Field,
    ProjectMark,
} from '@/apps/workspace/shared/workspace-ui';
import { Button, Input, Textarea, IconTile, Badge } from '@/shared/ui';
import { Camera, Orbit, ChevronRight } from 'lucide-react';
import { Link } from 'react-router';
import './profile.css';

export function ProfilePage({ projectHref }: { projectHref: string }) {
    return (
        <>
            <PageHeader title="Profile" description="Orbit Studio account" />
            <Panel className="profile-identity">
                <PersonAvatar name="Sofia Chen" size="large" />
                <div>
                    <h2>Sofia Chen</h2>
                    <p>Product Designer</p>
                </div>
                <Button variant="outline">
                    <Camera />
                    Change photo
                </Button>
            </Panel>
            <div className="workspace-split profile-grid">
                <Panel>
                    <PanelHeading title="Personal information" />
                    <form onSubmit={(event) => event.preventDefault()}>
                        <div className="panel-body form-grid">
                            <Field label="Full name" id="profile-full-name">
                                <Input id="profile-full-name" defaultValue="Sofia Chen" />
                            </Field>
                            <Field label="Display name" id="profile-display-name">
                                <Input id="profile-display-name" defaultValue="Sofia" />
                            </Field>
                            <Field label="Email" id="profile-email">
                                <Input
                                    id="profile-email"
                                    type="email"
                                    defaultValue="sofia.chen@orbitstudio.example"
                                />
                            </Field>
                            <Field label="Job title" id="profile-title">
                                <Input id="profile-title" defaultValue="Product Designer" />
                            </Field>
                            <div className="form-span">
                                <Field label="Bio" id="profile-bio">
                                    <Textarea
                                        id="profile-bio"
                                        rows={3}
                                        placeholder="Tell your teammates a little about yourself…"
                                    />
                                </Field>
                            </div>
                        </div>
                        <footer className="form-footer">
                            <Button type="reset" variant="outline">
                                Cancel
                            </Button>
                            <Button type="submit">Save changes</Button>
                        </footer>
                    </form>
                </Panel>
                <Panel>
                    <PanelHeading title="Workspace" />
                    <div className="panel-body profile-workspace">
                        <div>
                            <IconTile icon={Orbit} tone="orange" />
                            <span>
                                <strong>Orbit Studio</strong>
                                <Badge variant="secondary">Member</Badge>
                            </span>
                        </div>
                        <small>CURRENT PROJECT</small>
                        <Link to={projectHref}>
                            <ProjectMark size="small" />
                            <strong>Atlas</strong>
                            <ChevronRight />
                        </Link>
                    </div>
                </Panel>
            </div>
        </>
    );
}
