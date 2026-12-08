import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import DormitoryLayout from './Layout';

type Field = {
    name: string;
    label: string;
    type: string;
    step?: string;
    min?: string;
    max?: string;
    readonly?: boolean;
};

type Column = { label: string; value: string };

type Props = {
    resource: string;
    archived: boolean;
    definition: {
        title: string;
        singular: string;
        fields: Field[];
        columns: Column[];
        searchable: string[];
        routePrefix: string;
        routeParameter: string;
    };
    records: {
        data: Record<string, unknown>[];
        total: number;
        current_page: number;
        last_page: number;
        first_page_url: string | null;
        last_page_url: string | null;
        next_page_url: string | null;
        prev_page_url: string | null;
    };
    editing: Record<string, unknown> | null;
    search: string;
    formOptions: Record<string, Record<string, string>>;
};

function getValue(record: Record<string, unknown> | null, path: string): unknown {
    return path.split('.').reduce<unknown>((value, key) => {
        if (typeof value !== 'object' || value === null) {
            return undefined;
        }
        return (value as Record<string, unknown>)[key];
    }, record);
}

export default function Manage(props: Props) {
    const { errors } = usePage().props as unknown as { errors: Record<string, string> };
    const initialValues = useMemo(() => {
        const values: Record<string, unknown> = {};
        props.definition.fields.forEach((field) => {
            values[field.name] = props.editing ? getValue(props.editing, field.name) : '';
        });
        if (!props.editing) {
            values.total_paid = '0.00';
        }
        return values;
    }, [props.definition.fields, props.editing]);
    const [values, setValues] = useState(initialValues);

    useEffect(() => setValues(initialValues), [initialValues]);

    const updateValue = (name: string, value: unknown) => {
        if (
            (name === 'monthly_rate' || name === 'security_deposit')
            && String(value) !== ''
            && !/^\d{1,6}(?:\.\d{0,2})?$/.test(String(value))
        ) {
            return;
        }

        const sanitizedValue = name === 'student_name' && typeof value === 'string'
            ? value.replace(/[^\p{L}\s]/gu, '')
            : value;

        setValues((current) => {
            const next = { ...current, [name]: sanitizedValue };
            if (name === 'monthly_rate' || name === 'security_deposit') {
                const monthly = Number.parseFloat(String(next.monthly_rate ?? '')) || 0;
                const deposit = Number.parseFloat(String(next.security_deposit ?? '')) || 0;
                next.total_paid = (monthly + deposit).toFixed(2);
            }
            return next;
        });
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (props.editing) {
            router.put(`/${props.resource === 'bed-slots' ? 'bed-slots' : props.definition.routePrefix.replace('dormitory.', '')}/${props.editing.id}`, values as Record<string, string | number>);
            return;
        }
        router.post(`/${props.definition.routePrefix.replace('dormitory.', '')}`, values as Record<string, string | number>);
    };

    const routePrefix = `/${props.definition.routePrefix.replace('dormitory.', '')}`;

    return (
        <>
            <Head title={props.definition.title} />
            <DormitoryLayout>
                <div className="manage-intro">
                    <div><p className="page-kicker">DORMITORY RECORDS</p><h2>{props.definition.title}</h2></div>
                    <div className="manage-intro-actions">
                        {props.resource === 'students' && (
                            <Link className="text-link" href={props.archived ? routePrefix : `${routePrefix}?archived=1`}>
                                {props.archived ? 'View active students' : 'View archive'}
                            </Link>
                        )}
                        <span className="record-count">{props.records.total} {props.records.total === 1 ? 'record' : 'records'}</span>
                    </div>
                </div>
                <div className={`manage-layout${props.resource === 'students' && props.archived ? ' manage-layout-archive' : ''}`}>
                    {!(props.resource === 'students' && props.archived) && <section className="panel form-panel">
                        <div className="panel-heading">
                            <h2>{props.editing ? `Edit ${props.definition.singular}` : `Add ${props.definition.singular}`}</h2>
                            {props.editing && <Link href={routePrefix} aria-label="Cancel editing">×</Link>}
                        </div>
                        <form method="POST" onSubmit={submit} className="record-form">
                            {props.definition.fields.map((field) => {
                                const options = props.formOptions[field.name] ?? {};
                                const value = values[field.name];
                                return (
                                    <label className="form-field" key={field.name} htmlFor={field.name}>
                                        <span>{field.label} <i>*</i></span>
                                        {field.type === 'select' ? (
                                            <select id={field.name} name={field.name} value={String(value ?? '')} onChange={(event) => updateValue(field.name, event.target.value)} required>
                                                <option value="">Choose {field.label.toLowerCase()}</option>
                                                {Object.entries(options).map(([optionValue, label]) => (
                                                    <option key={optionValue} value={optionValue}>{label}</option>
                                                ))}
                                            </select>
                                        ) : (
                                            <input
                                                id={field.name}
                                                name={field.name}
                                                type={field.type}
                                                step={field.step}
                                                min={field.min ?? '0'}
                                                max={field.max}
                                                readOnly={field.readonly}
                                                value={value === null || value === undefined ? '' : String(value)}
                                                onChange={(event) => updateValue(field.name, event.target.value)}
                                                required
                                            />
                                        )}
                                        {errors[field.name] && <small className="field-error">{errors[field.name]}</small>}
                                    </label>
                                );
                            })}
                            <button className="button button-primary button-full" type="submit">
                                {props.editing ? 'Save changes' : `Add ${props.definition.singular}`}
                            </button>
                        </form>
                    </section>}
                    <section className="panel table-panel">
                        <div className="table-scroll">
                            <table>
                                <thead><tr>{props.definition.columns.map((column) => <th key={column.value}>{column.label}</th>)}<th>Actions</th></tr></thead>
                                <tbody>
                                    {props.resource === 'students' && props.archived && props.records.data.length === 0 ? (
                                        <tr>
                                            <td className="table-empty" colSpan={props.definition.columns.length + 1}>
                                                No archived students yet.
                                            </td>
                                        </tr>
                                    ) : props.records.data.map((entry) => (
                                        <tr key={String(entry.id)}>
                                            {props.definition.columns.map((column) => {
                                                const cell = getValue(entry, column.value);
                                                const isAmount = ['monthly_rate', 'security_deposit', 'total_paid'].includes(column.value);
                                                return <td key={column.value}>{isAmount ? `₱${Number(cell).toFixed(2)}` : String(cell ?? '')}</td>;
                                            })}
                                            <td>
                                                <div className="row-actions">
                                                    {props.resource === 'students' ? (
                                                        props.archived ? (
                                                            <button className="restore-link" type="button" onClick={() => router.post(`${routePrefix}/${String(entry.id)}/restore`)}>
                                                                Restore
                                                            </button>
                                                        ) : (
                                                            <>
                                                                <Link className="edit-link" href={`${routePrefix}/${String(entry.id)}/edit`}>Edit</Link>
                                                                <button className="archive-link" type="button" onClick={() => {
                                                                    if (window.confirm('Archive this student? The record and contract history will be kept.')) {
                                                                        router.post(`${routePrefix}/${String(entry.id)}/archive`);
                                                                    }
                                                                }}>Archive</button>
                                                            </>
                                                        )
                                                    ) : (
                                                        <>
                                                            <Link className="edit-link" href={`${routePrefix}/${String(entry.id)}/edit`}>Edit</Link>
                                                            <button className="delete-link" type="button" onClick={() => {
                                                                if (window.confirm('Delete this record?')) router.delete(`${routePrefix}/${String(entry.id)}`);
                                                            }}>Delete</button>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </DormitoryLayout>
        </>
    );
}
