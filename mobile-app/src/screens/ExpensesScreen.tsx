import { useState } from 'react';
import { ScrollView, Text, View } from 'react-native';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api, pickImage, takePhoto } from '../api/client';
import { AppButton, Badge, Card, EmptyState, Field, LoadingBlock, Row, Screen } from '../components/ui';
import { colors } from '../theme/theme';

function today() {
  return new Date().toISOString().slice(0, 10);
}

const EXPENSE_CATEGORIES = ['travel', 'food', 'fuel', 'stationery', 'misc'];

export function ExpensesScreen() {
  const queryClient = useQueryClient();
  const expenses = useQuery({ queryKey: ['expenses'], queryFn: api.expenses });

  const [category, setCategory] = useState('travel');
  const [amount, setAmount] = useState('');
  const [description, setDescription] = useState('');
  const [expenseDate, setExpenseDate] = useState(today());
  const [billImage, setBillImage] = useState<string | null>(null);
  const [showForm, setShowForm] = useState(false);

  const create = useMutation({
    mutationFn: () =>
      api.createExpense({
        category,
        amount: Number(amount),
        description: description || undefined,
        expense_date: expenseDate,
        bill_image: billImage ?? undefined,
      }),
    onSuccess: () => {
      setAmount('');
      setDescription('');
      setBillImage(null);
      setShowForm(false);
      queryClient.invalidateQueries({ queryKey: ['expenses'] });
    },
  });

  if (!showForm) {
    return (
      <Screen title="Expenses" subtitle="Submit field expenses for approval.">
        <AppButton label="+ New Expense" onPress={() => setShowForm(true)} />
        {expenses.isLoading ? <LoadingBlock /> : null}
        {expenses.data?.expenses.length === 0 ? <EmptyState title="No expenses" message="Tap '+ New Expense' to submit one." /> : null}
        {expenses.data?.expenses.map((expense) => (
          <Card key={expense.id}>
            <Row>
              <Badge label={expense.status} tone={expense.status === 'approved' ? 'success' : expense.status === 'rejected' ? 'danger' : 'warning'} />
              {expense.bill_image ? <Text style={{ color: colors.primary, fontSize: 12 }}>📎 Bill</Text> : null}
            </Row>
            <Text style={{ color: colors.ink, fontWeight: '900', fontSize: 17 }}>₹{Number(expense.amount).toFixed(2)} · {expense.category}</Text>
            <Text style={{ color: colors.muted }}>{expense.expense_date}</Text>
            {expense.description ? <Text style={{ color: colors.muted }}>{expense.description}</Text> : null}
            {expense.rejection_reason ? <Text style={{ color: colors.danger }}>Reason: {expense.rejection_reason}</Text> : null}
          </Card>
        ))}
      </Screen>
    );
  }

  return (
    <Screen title="New Expense" subtitle="Submit a field expense for approval.">
      <ScrollView keyboardShouldPersistTaps="handled">
        <Card>
          <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 13, marginBottom: 6 }}>Category</Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6 }}>
            {EXPENSE_CATEGORIES.map((cat) => (
              <AppButton
                key={cat}
                label={cat.charAt(0).toUpperCase() + cat.slice(1)}
                onPress={() => setCategory(cat)}
                variant={category === cat ? 'primary' : 'ghost'}
              />
            ))}
          </View>

          <Field label="Amount" value={amount} onChangeText={setAmount} keyboardType="decimal-pad" />
          <Field label="Date" value={expenseDate} onChangeText={setExpenseDate} placeholder="YYYY-MM-DD" />
          <Field label="Description" value={description} onChangeText={setDescription} multiline placeholder="What was this for?" />

          <View style={{ marginBottom: 12 }}>
            <Text style={{ color: colors.ink, fontWeight: '700', fontSize: 13, marginBottom: 6 }}>Bill / Proof image</Text>
            <Row>
              <AppButton label="Camera" onPress={async () => { const img = await takePhoto(); if (img) setBillImage(img); }} variant="secondary" />
              <AppButton label="Gallery" onPress={async () => { const img = await pickImage(); if (img) setBillImage(img); }} variant="secondary" />
            </Row>
            {billImage ? <Text style={{ color: colors.success, marginTop: 4 }}>Image attached ({billImage.length} bytes)</Text> : null}
          </View>

          <AppButton
            label="Submit expense"
            onPress={() => create.mutate()}
            loading={create.isPending}
            disabled={!category || !amount || !expenseDate}
          />
          {create.error ? <Text style={{ color: colors.danger }}>{create.error instanceof Error ? create.error.message : 'Submit failed'}</Text> : null}
          {create.isSuccess ? <Text style={{ color: colors.success, fontWeight: '900' }}>Expense submitted for approval!</Text> : null}

          <AppButton label="Back" onPress={() => setShowForm(false)} variant="ghost" />
        </Card>
      </ScrollView>
    </Screen>
  );
}
