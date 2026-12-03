/** Schemas sent by the server (App\Admin\Field::toArray). */

export type FieldType =
    | 'text'
    | 'icon'
    | 'textarea'
    | 'html'
    | 'slug'
    | 'number'
    | 'checkbox'
    | 'datetime'
    | 'color'
    | 'media'
    | 'select'
    | 'multiselect'
    | 'list'
    | 'json'
    | 'repeater'
    | 'group'
    | 'variant';

export interface Option {
    value: string;
    label: string;
}

export interface FieldSchema {
    name: string;
    type: FieldType;
    label: string;
    hint?: string;
    required?: boolean;
    translatable?: boolean;
    half?: boolean;
    min?: number;
    max?: number;
    step?: number;
    on?: string;
    mediaTypes?: string[];
    options?: Option[];
    fields?: FieldSchema[];
    variants?: Record<string, FieldSchema[]>;
}

export type FieldValues = Record<string, unknown>;

export interface LocaleMeta {
    code: string;
    name: string;
    dir: 'ltr' | 'rtl';
}

export interface ResourceMeta {
    key: string;
    title: string;
    singular: string;
    description: string;
    icon: string;
    group: string;
}

export interface MediaItem {
    id: number;
    url: string | null;
    type: string;
    mime: string;
    name: string;
    size: number;
    width: number | null;
    height: number | null;
    alt: Record<string, string>;
    created_at: string | null;
}
