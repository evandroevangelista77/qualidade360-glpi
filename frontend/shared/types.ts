import type { Person } from './Parts';

/** Contrato JSON versionado (espelha src/Dto/*.php). */
export const VERSION = 1;

export type Opt = { value: string; label: string };

export type DocRow = {
    id: number; code: string; title: string;
    type: string; typeLabel: string; typeColor: string;
    status: string; statusLabel: string; statusColor: string;
    review: '' | 'vencido' | 'a_vencer'; nextReview: string | null; effective: string | null; revision: string;
    areaId: number; area: string; processId: number; process: string;
    owner: Person; approver: Person;
    requiresAck: boolean; obligated: number; read: number; pending: number; pct: number | null;
    source: string; mePending: boolean; snippet?: string;
};

export type Group = { id: number; name: string; areaId: number; area: string; total: number; vigentes: number; vencidos: number; rascunhos: number; obligated: number; read: number; pct: number | null; docs: DocRow[] };
export type Kpi = { key: string; label: string; value: string; sub: string; color: string; docs: DocRow[] };
export type PainelData = { version: number; kpis: Kpi[]; byArea: Group[]; byProcess: Group[]; canAll: boolean; canEdit: boolean };
export type DocumentosData = {
    version: number; rows: DocRow[]; canCreate: boolean;
    options: { types: Opt[]; statuses: Opt[]; areas: Opt[]; processes: Opt[]; reviews: Opt[] };
};
export type Revision = { id: number; label: string; effective: string | null; summary: string; file: boolean; fileName: string; status: string; by: string; when: string; reads: number };
export type TargetRule = { kind: string; refId: number; label: string };
export type PersonRead = { id: number; name: string; status: 'lido' | 'pendente' | 'extra'; readAt: string | null; ip: string; method: string };
export type DocFull = DocRow & { notes: string; reviewMonths: number; sourceRef: string; ownerId: number; approverId: number; revisionId: number; hasFile: boolean; clauses?: string[] };
export type FormOptions = { types: Opt[]; areas: Opt[]; processes: Opt[]; users: Opt[]; kinds: Opt[]; ackDays: number; clauses?: Opt[] };
export type DocumentoData = {
    version: number; doc: DocFull | null; revisions?: Revision[]; targets?: TargetRule[]; people?: PersonRead[];
    content?: { revision: string; status: string; chars: number; text: string };
    me?: { pending: boolean; doneAt: string | null; ip: string };
    history?: { when: string; who: string; action: string; detail: string }[];
    canEdit: boolean; canPublish?: boolean; canAll?: boolean; canConfig?: boolean; canDelete?: boolean;
    options?: FormOptions; defaults?: { reviewMonths: number; ownerId: number };
};
export type LeiturasData = {
    version: number; todo: DocRow[];
    done: { id: number; code: string; title: string; revision: string; readAt: string; current: boolean; area: string }[];
};
export type PersonPending = { id: number; name: string; total: number; pending: number; docs: { id: number; code: string; title: string; revision: string; since: string | null }[] };
export type CienciaData = { version: number; rows: DocRow[]; people: PersonPending[]; options: { areas: Opt[]; processes: Opt[]; types: Opt[] } };
export type AreaRow = { id: number; name: string; groupId: number; group: string; owner: Person; ownerId: number; active: boolean; source: string; docs: number; processes: number };
export type ProcessRow = { id: number; code: string; name: string; areaId: number; area: string; owner: Person; ownerId: number; description: string; active: boolean; source: string; docs: number };
export type CadastrosData = { version: number; areas: AreaRow[]; processes: ProcessRow[]; options: { groups: Opt[]; users: Opt[]; areas: Opt[] }; canConfig: boolean };
export type ImportRow = { line: number; file: string; code: string; title: string; type: string; area: string; process: string; revision: number; action: 'novo' | 'atualizar' | 'igual' | 'erro'; note: string };
export type ImportResult = { ok: boolean; error?: string; rows: ImportRow[]; counts: Record<string, number>; applied: boolean };

// ---- entrega 2: auditorias, não conformidades/CAPA, riscos e indicadores ----
export type SgsField = { key: string; label: string; type: string; span: 'all' | null; required: boolean; options: Opt[] | null };
export type SgsRow = {
    id: number; code: string; title: string; group: string; color: string; statusLabel: string; overdue: boolean; due: string | null;
    owner: { name: string; initials: string; hue: number } | null; area: string; process: string;
    cells: Record<string, string>; values: Record<string, string>;
    clauses: string[];
    extra: { flag?: AreaFlagInfo | null; capas?: { id: number; code: string; text: string; status: string; due: string | null }[]; series?: { period: string; value: number; note: string }[] };
};
export type AreaFlagInfo = {
    state: string; label: string; color: string; pendingPeople: number; docsPending: number; docsTotal: number;
    docs: { id: number; code: string; title: string; revision: string; total: number; read: number; pending: string[]; pendingCount?: number }[];
    first: { at: string; state: string; stateLabel: string; pendingPeople: number; docsPending: number } | null;
};
export type AreaFlagRow = { areaId: number; area: string; openNcs: number; ncCodes: string[]; docs: number; docsPending: number; pendingPeople: number; signal: string; signalLabel: string; color: string };
export type NormaClause = {
    id: number; code: string; title: string; phase: string; standard: string; docs: number; ncOpen: number; audits: number; risks: number; state: string;
    docList: { id: number; code: string; title: string; status: string; revision: string }[]; ncList: { id: number; code: string; title: string; open: boolean }[];
    auditList: { id: number; code: string; title: string }[]; riskList: { id: number; code: string; title: string }[];
};
export type NormasData = { version: 1; phases: { key: string; label: string; color: string; total: number; covered: number; gaps: number; ncOpen: number }[]; rows: NormaClause[] };
export type SgsKpi = { label: string; value: string; color: string; filter: string; sub: string };
export type SgsEntity = {
    key: string; label: string; plural: string; dueLabel: string; columns: { key: string; label: string }[]; fields: SgsField[];
    groups: { key: string; label: string; color: string }[]; kpis: SgsKpi[]; rows: SgsRow[];
};
export type SgsData = {
    version: 1; entities: SgsEntity[]; canEdit: boolean; canDelete: boolean; areaFlags: AreaFlagRow[];
    options: Record<'user' | 'area' | 'process' | 'audit' | 'nc' | 'clause', Opt[]>;
};
