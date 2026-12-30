import { useState } from 'react';
import { ScrollView, Text, View } from 'react-native';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api, pickImage, takePhoto } from '../api/client';
import { AppButton, Badge, Card, EmptyState, Field, LoadingBlock, Row, Screen } from '../components/ui';
import { colors, spacing } from '../theme/theme';
import type { Task } from '../types';

const STATUS_LABELS: Record<string, string> = { pending: 'Pending', in_progress: 'In Progress', completed: 'Completed' };

function toneForStatus(status: string) {
  if (status === 'completed') return 'success' as const;
  if (status === 'in_progress') return 'warning' as const;
  return 'neutral' as const;
}

function parseTaskDescription(description?: string | null) {
  if (!description) return { text: '', details: null as Record<string, any> | null };

  try {
    const parsed = JSON.parse(description);
    if (parsed && typeof parsed === 'object') return { text: '', details: parsed };
  } catch {
    // Plain text task description.
  }

  return { text: description, details: null };
}

function formatDateOnly(value?: string | null) {
  if (!value) return '';
  return value.slice(0, 10);
}

function TaskCard({ task, onUpdated }: { task: Task; onUpdated: () => void }) {
  const queryClient = useQueryClient();
  const parsedDescription = parseTaskDescription(task.description);
  const details = parsedDescription.details;
  const categoryLabel = task.category?.trim() || 'general';
  const [proofNotes, setProofNotes] = useState(task.proof_notes ?? '');
  const [proofImage, setProofImage] = useState<string | null>(null);
  const [expanded, setExpanded] = useState(false);
  const [editing, setEditing] = useState(false);
  const [prevExpanded, setPrevExpanded] = useState(false);
  const [editTitle, setEditTitle] = useState(task.title);
  const [editDesc, setEditDesc] = useState(parsedDescription.text || details?.notes || '');

  const [editPriority, setEditPriority] = useState(task.priority ?? 'medium');
  const [editDeadline, setEditDeadline] = useState(formatDateOnly(task.deadline));
  const [editCategory, setEditCategory] = useState(categoryLabel);

  const update = useMutation({
    mutationFn: (status: string) =>
      api.updateTaskStatus(task.id, {
        status,
        proof_notes: proofNotes || undefined,
        proof_image: proofImage ?? undefined,
      }),
    onSuccess: () => { setProofImage(null); queryClient.invalidateQueries({ queryKey: ['tasks'] }); onUpdated(); },
  });

  const saveTask = useMutation({
    mutationFn: () => api.updateTask(task.id, {
      title: editTitle.trim(),
      description: details ? JSON.stringify({ ...details, notes: editDesc || null }) : editDesc || undefined,
      category: editCategory,
      priority: editPriority,
      deadline: editDeadline || undefined,
    }),
    onSuccess: () => {
      setEditing(false);
      queryClient.invalidateQueries({ queryKey: ['tasks'] });
      onUpdated();
    },
  });

  const isCompleted = task.status === 'completed';

  return (
    <Card>
      <Row>
        <Badge label={STATUS_LABELS[task.status] ?? task.status} tone={toneForStatus(task.status)} />
        <Badge label={task.priority ?? 'medium'} tone={task.priority === 'high' ? 'danger' : 'neutral'} />
        <Badge label={categoryLabel} tone="neutral" />
      </Row>
      {editing ? (
        <View style={{ gap: spacing.sm }}>
          <Field label="Title *" value={editTitle} onChangeText={setEditTitle} placeholder="Task title" />
          <Field label={details ? 'Notes' : 'Description'} value={editDesc} onChangeText={setEditDesc} placeholder="Task details..." multiline />
          {details?.farmer_name ? <Text style={{ color: colors.muted }}>Farmer: {details.farmer_name}</Text> : null}
          {details?.product_id ? <Text style={{ color: colors.muted }}>Product #{details.product_id}</Text> : null}
          {details?.shop_id ? <Text style={{ color: colors.muted }}>Shop #{details.shop_id}</Text> : null}
          {details?.outcome ? <Text style={{ color: colors.warning }}>Outcome: {details.outcome}</Text> : null}
          <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 13 }}>Category</Text>
          <Row>{['general', 'shop_visit', 'demo_activity', 'payment_followup'].map((c) => (<AppButton key={c} label={c} onPress={() => setEditCategory(c)} variant={editCategory === c ? 'primary' : 'ghost'} />))}</Row>
          <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 13 }}>Priority</Text>
          <Row>{['low', 'medium', 'high'].map((p) => (<AppButton key={p} label={p} onPress={() => setEditPriority(p)} variant={editPriority === p ? 'primary' : 'ghost'} />))}</Row>
          <Field label="Deadline (YYYY-MM-DD)" value={editDeadline} onChangeText={setEditDeadline} placeholder="Optional" />
          <Row>
            <AppButton label="Save task" onPress={() => saveTask.mutate()} loading={saveTask.isPending} disabled={!editTitle.trim()} />
            <AppButton label="Cancel" onPress={() => { setEditing(false); setExpanded(prevExpanded); }} variant="ghost" />
          </Row>
          {saveTask.error ? <Text style={{ color: colors.danger }}>{saveTask.error instanceof Error ? saveTask.error.message : 'Save failed'}</Text> : null}
        </View>
      ) : (
        <>
          <Text style={{ color: colors.ink, fontSize: 17, fontWeight: '900' }}>{task.title}</Text>
          {expanded && parsedDescription.text ? <Text style={{ color: colors.muted }}>{parsedDescription.text}</Text> : null}
          {expanded && details?.farmer_name ? <Text style={{ color: colors.muted }}>Farmer: {details.farmer_name}</Text> : null}
          {expanded && details?.outcome ? <Text style={{ color: colors.warning }}>Outcome: {details.outcome}</Text> : null}
          {task.deadline ? <Text style={{ color: colors.muted }}>Due: {formatDateOnly(task.deadline)}</Text> : null}
        </>
      )}
      {task.proof_image ? <Text style={{ color: colors.success }}>✅ Proof submitted</Text> : null}
      {task.assigned_by ? <Text style={{ color: colors.muted, fontSize: 12 }}>By: {task.assigned_by}</Text> : null}

      {expanded && !isCompleted && !editing ? (
        <View style={{ marginTop: spacing.sm }}>
          <Field label="Proof notes" value={proofNotes} onChangeText={setProofNotes} placeholder="Completion notes..." multiline />
          <Row>
            <AppButton label="Camera" onPress={async () => { const img = await takePhoto(); if (img) setProofImage(img); }} variant="secondary" />
            <AppButton label="Gallery" onPress={async () => { const img = await pickImage(); if (img) setProofImage(img); }} variant="secondary" />
          </Row>
          {proofImage ? <Text style={{ color: colors.success, fontSize: 12 }}>Image ready</Text> : null}
          <Row>
            <AppButton label="Start" onPress={() => update.mutate('in_progress')} variant="secondary" loading={update.isPending} disabled={task.status === 'in_progress' || task.status === 'completed'} />
            <AppButton label="Complete" onPress={() => update.mutate('completed')} loading={update.isPending} disabled={task.status === 'completed'} />
          </Row>
          {update.error ? <Text style={{ color: colors.danger }}>{update.error instanceof Error ? update.error.message : 'Update failed'}</Text> : null}
        </View>
      ) : null}
      {!editing ? (
        <Row>
          <AppButton label="Edit" onPress={() => { setPrevExpanded(expanded); setEditing(true); setExpanded(true); }} variant="secondary" />
          <AppButton label={expanded ? 'Collapse' : 'Details'} onPress={() => setExpanded(!expanded)} variant="ghost" />
        </Row>
      ) : null}
    </Card>
  );
}

export function TasksScreen() {
  const queryClient = useQueryClient();
  const tasks = useQuery({ queryKey: ['tasks'], queryFn: api.tasks });
  const [filter, setFilter] = useState<string>('all');
  const [showCreate, setShowCreate] = useState(false);
  const [newTitle, setNewTitle] = useState('');
  const [newDesc, setNewDesc] = useState('');
  const [newCategory, setNewCategory] = useState('general');
  const [newPriority, setNewPriority] = useState('medium');
  const [newDeadline, setNewDeadline] = useState('');

  const create = useMutation({
    mutationFn: () => api.createTask({ title: newTitle, description: newDesc || undefined, category: newCategory, priority: newPriority, deadline: newDeadline || undefined }),
    onSuccess: () => { setNewTitle(''); setNewDesc(''); setNewDeadline(''); setShowCreate(false); queryClient.invalidateQueries({ queryKey: ['tasks'] }); },
  });

  const filtered = tasks.data?.tasks.filter((t) => filter === 'all' || t.status === filter || t.category === filter) ?? [];

  if (showCreate) {
    return (
      <Screen title="New Task" subtitle="Create a new task for yourself" edges={['top', 'left', 'right']}>
        <ScrollView keyboardShouldPersistTaps="handled">
          <Card>
            <Field label="Title *" value={newTitle} onChangeText={setNewTitle} placeholder="Task title" />
            <Field label="Description" value={newDesc} onChangeText={setNewDesc} multiline placeholder="Task details..." />
            <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 13, marginTop: 8, marginBottom: 4 }}>Category</Text>
            <Row>{['general', 'shop_visit', 'demo_activity', 'payment_followup'].map((c) => (<AppButton key={c} label={c} onPress={() => setNewCategory(c)} variant={newCategory === c ? 'primary' : 'ghost'} />))}</Row>
            <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 13, marginTop: 8, marginBottom: 4 }}>Priority</Text>
            <Row>{['low', 'medium', 'high'].map((p) => (<AppButton key={p} label={p} onPress={() => setNewPriority(p)} variant={newPriority === p ? 'primary' : 'ghost'} />))}</Row>
            <Field label="Deadline (YYYY-MM-DD)" value={newDeadline} onChangeText={setNewDeadline} placeholder="Optional" />
            <AppButton label="Create task" onPress={() => create.mutate()} loading={create.isPending} disabled={!newTitle.trim()} />
            {create.error ? <Text style={{ color: colors.danger }}>{create.error instanceof Error ? create.error.message : 'Create failed'}</Text> : null}
            <AppButton label="Back" onPress={() => setShowCreate(false)} variant="ghost" />
          </Card>
        </ScrollView>
      </Screen>
    );
  }

  return (
    <Screen title="Tasks" subtitle="Assigned field work and status updates." edges={['top', 'left', 'right']}>
      <Row>
        <AppButton label="+ New Task" onPress={() => setShowCreate(true)} />
        <AppButton label="Refresh" onPress={() => tasks.refetch()} variant="ghost" />
      </Row>
      <Row style={{ marginVertical: spacing.sm }}>
        {['all', 'pending', 'in_progress', 'completed'].map((f) => (
          <AppButton key={f} label={f === 'all' ? 'All' : STATUS_LABELS[f] ?? f} onPress={() => setFilter(f)} variant={filter === f ? 'primary' : 'ghost'} />
        ))}
      </Row>
      {tasks.isLoading ? <LoadingBlock /> : null}
      {filtered.length === 0 ? <EmptyState title={filter === 'all' ? 'No tasks assigned' : `No ${filter} tasks`} message="Create a new task to get started." /> : null}
      {filtered.map((task) => <TaskCard key={task.id} task={task} onUpdated={() => tasks.refetch()} />)}
    </Screen>
  );
}
