import { Text, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useQuery } from '@tanstack/react-query';
import { api } from '../api/client';
import { AppButton, Badge, Card, LoadingBlock, Row, Screen } from '../components/ui';
import { useAuthStore } from '../store/authStore';
import { colors } from '../theme/theme';

const STATUS_LABELS: Record<string, string> = {
  not_started: 'Not Started',
  active: 'Active',
  paused: 'On Break',
  completed: 'Completed',
};

function statusLabel(status: string): string {
  return STATUS_LABELS[status] ?? status;
}

function StatCard({ label, value }: { label: string; value: string | number }) {
  return (
    <Card style={{ flex: 1, minWidth: 145 }}>
      <Text style={{ color: colors.muted, fontWeight: '700' }}>{label}</Text>
      <Text style={{ color: colors.ink, fontSize: 24, fontWeight: '900' }}>{value}</Text>
    </Card>
  );
}

export function DashboardScreen() {
  const navigation = useNavigation<any>();
  const user = useAuthStore((state) => state.user);
  const signOut = useAuthStore((state) => state.signOut);
  const attendance = useQuery({ queryKey: ['attendance'], queryFn: api.attendanceStatus });
  const tasks = useQuery({ queryKey: ['tasks'], queryFn: api.tasks });
  const shops = useQuery({ queryKey: ['shops'], queryFn: api.shops });
  const orders = useQuery({ queryKey: ['orders'], queryFn: api.orders });

  const openTasks = tasks.data?.tasks.filter((task) => task.status !== 'completed').length ?? 0;
  const demos = tasks.data?.tasks.filter((task) => task.category === 'demo_activity').length ?? 0;
  const attStatus = statusLabel(attendance.data?.status ?? 'not_started');
  const attTone = attendance.data?.status === 'active' ? 'success' as const : 'neutral' as const;

  return (
    <Screen title={`Hi, ${user?.name ?? 'Team'}`} subtitle="Today at a glance" edges={['top', 'left', 'right']}>
      {attendance.isLoading ? <LoadingBlock label="Loading dashboard..." /> : null}
      <Card>
        <Row>
          <Badge label={attStatus} tone={attTone} />
          <Text style={{ color: colors.muted, flex: 1 }}>Attendance · {attendance.data?.total_hours ? `${attendance.data.total_hours}h` : 'No hours yet'}</Text>
        </Row>
        <Row>
          <AppButton label="Attendance" onPress={() => navigation.navigate('Attendance')} variant="secondary" />
          <AppButton label="Scan GTIN" onPress={() => navigation.navigate('Scanner')} variant="ghost" />
        </Row>
      </Card>
      <Row>
        <StatCard label="Open tasks" value={openTasks} />
        <StatCard label="Active shops" value={shops.data?.shops.length ?? 0} />
        <StatCard label="Orders" value={orders.data?.orders.length ?? 0} />
        <StatCard label="Demos" value={demos} />
      </Row>
      <Card>
        <Text style={{ color: colors.ink, fontSize: 17, fontWeight: '900' }}>Quick actions</Text>
        <Row>
          <AppButton label="New shop" onPress={() => navigation.navigate('Shops')} variant="secondary" />
          <AppButton label="New order" onPress={() => navigation.navigate('Orders')} variant="secondary" />
          <AppButton label="New payment" onPress={() => navigation.navigate('Payments')} variant="secondary" />
          <AppButton label="New expense" onPress={() => navigation.navigate('Expenses')} variant="secondary" />
          <AppButton label="Product demo" onPress={() => navigation.navigate('ProductDemo')} variant="secondary" />
        </Row>
      </Card>
      <AppButton label="Sign out" onPress={signOut} variant="ghost" />
    </Screen>
  );
}
