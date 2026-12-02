import {
    Panel,
    PanelHeading,
    ProjectMark,
    Field,
    ChoiceField,
} from '@/apps/workspace/shared/workspace-ui';
import { Button, Input, Textarea, IconTile } from '@/shared/ui';
import { Image, Archive } from 'lucide-react';
import { members } from './members';

export function GeneralSettings() {
    return (
        <form id="general-settings" onSubmit={(event) => event.preventDefault()}>
            <div className="workspace-split settings-split">
                <Panel>
                    <PanelHeading title="Project details" />
                    <div className="panel-body form-grid project-identity-form">
                        <div className="form-span project-icon-field">
                            <ProjectMark />
                            <span>
                                <strong>Project icon</strong>
                            </span>
                            <Button type="button" variant="outline" size="sm">
                                <Image />
                                Change icon
                            </Button>
                        </div>
                        <Field label="Project name" id="settings-project-name">
                            <Input id="settings-project-name" defaultValue="Atlas" />
                        </Field>
                        <Field
                            label="Project key"
                            id="settings-project-key"
                            hint="Used in task keys like AT-146."
                        >
                            <Input id="settings-project-key" defaultValue="AT" />
                        </Field>
                        <div className="form-span">
                            <Field label="Description" id="settings-description">
                                <Textarea
                                    id="settings-description"
                                    rows={3}
                                    defaultValue="Product development and release planning"
                                />
                            </Field>
                        </div>
                    </div>
                </Panel>
                <Panel>
                    <PanelHeading title="Access and ownership" />
                    <div className="panel-body settings-access">
                        <Field label="Project lead" id="settings-lead">
                            <ChoiceField
                                id="settings-lead"
                                initial="Sofia Chen"
                                options={members.map(({ name }) => name)}
                            />
                        </Field>
                        <Field
                            label="Visibility"
                            id="settings-visibility"
                            hint="Members of Orbit Studio can find and open this project."
                        >
                            <ChoiceField
                                id="settings-visibility"
                                initial="Workspace"
                                options={['Workspace', 'Private']}
                            />
                        </Field>
                    </div>
                </Panel>
            </div>
            <Panel className="project-lifecycle">
                <IconTile icon={Archive} tone="orange" />
                <div>
                    <h2>Project lifecycle</h2>
                    <p>Archiving hides Atlas from active project lists.</p>
                </div>
                <Button type="button" variant="outline" className="danger-button">
                    Archive project
                </Button>
            </Panel>
        </form>
    );
}
