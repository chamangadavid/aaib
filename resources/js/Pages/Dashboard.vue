<!-- Resources/js/Pages/Dashboard.vue -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {
  FileTextOutlined,
  SwapOutlined,
  FileDoneOutlined,
  IdcardOutlined,
  GiftOutlined,
  PhoneOutlined,
  UserOutlined,
  ReadOutlined,
  AppstoreOutlined,
  PictureOutlined,
  CalendarOutlined,
  SettingOutlined,
  DashboardOutlined,
  SafetyOutlined,
  TeamOutlined,
  MailOutlined,
  QuestionCircleOutlined,
  HistoryOutlined,
  BookOutlined,
  GlobalOutlined,
  BarChartOutlined,
  PlusCircleOutlined,
  NotificationOutlined,
  AuditOutlined,
  BuildOutlined,
  HomeOutlined,
  StarOutlined,
  RocketOutlined,
  TrophyOutlined,
  UsergroupAddOutlined,
  PieChartFilled,
  PieChartOutlined,
  CarOutlined,
  PlayCircleOutlined,
  QuestionOutlined,
  QuestionCircleFilled,
  QuestionCircleTwoTone,
  PhoneFilled,
  PhoneTwoTone,
  FolderAddFilled,
  FolderOpenFilled,
  InfoCircleFilled,
  InboxOutlined,
  LineChartOutlined,
  RiseOutlined,
  FallOutlined,
  UserAddOutlined
} from '@ant-design/icons-vue'
import { Head, usePage,router } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import { Modal, Button } from 'ant-design-vue';   // add these


import Card from "@/Components/Auth/Card.vue";
import StartsCards from '@/Components/StartsCards.vue';
import PieChart from '@/Components/PieChart.vue';
import BarChart from '@/Components/BarChart.vue';
import History from './Site/History.vue';

// Props from Inertia
const props = defineProps({
  auth: Object,
  stats: Object,
  charts: Object,
  canViewDashboard: Boolean,
  canViewAnalytics: Boolean,
});

// Access shared Inertia props
//const page = usePage();

// Unread contact messages count
//const unreadContacts = computed(() => page.props.unreadContacts ?? 0);


// Grab the shared prop
const page = usePage();
const unreadCount = computed(() => page.props.unreadContacts ?? 0);

// Modal state
const showContactAlert = ref(false);

onMounted(() => {
  // Only show once per session (optional)
  const dismissed = sessionStorage.getItem('contactAlertDismissed');
  if (unreadCount.value > 0 && dismissed !== 'true') {
    // slight delay so it doesn't flash instantly on load
    setTimeout(() => {
      showContactAlert.value = true;
    }, 800);
  }
});

const goToContacts = () => {
  showContactAlert.value = false;
  sessionStorage.setItem('contactAlertDismissed', 'true');
  router.visit(route('contact.index')); // adjust route name
};

const dismissAlert = () => {
  showContactAlert.value = false;
  sessionStorage.setItem('contactAlertDismissed', 'true');
};

const markAllRead = async () => {
  await fetch(route('contacts.markAllAsRead'), {
    method: 'POST',
    headers: {
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      'Content-Type': 'application/json',
    },
  });
  showContactAlert.value = false;
  router.reload({ only: ['unreadContacts'] });
};




const activeKey = ref('1');

// Function to check if user has a permission
const can = (permission) => {
  if (props.auth?.user?.roles?.some(role => role.name === 'Super Admin')) {
    return true;
  }
  return props.auth?.permissions?.includes(permission);
};

// Chart insights
const chartInsights = computed(() => {
  if (!props.charts?.statusData?.length) return null;

  const total = props.charts.statusData.reduce((a, b) => a + b, 0);
  const maxValue = Math.max(...props.charts.statusData);
  const maxIndex = props.charts.statusData.indexOf(maxValue);
  const maxLabel = props.charts.statusLabels[maxIndex];
  const percentage = ((maxValue / total) * 100).toFixed(1);

  return {
    total,
    highest: { label: maxLabel, value: maxValue, percentage }
  };
});
</script>

<template>

  <Head title="Dashboard" />
  <AuthenticatedLayout>

    <!-- Contact Message Popup Alert -->
<a-modal
  v-model:open="showContactAlert"
  :footer="null"
  :closable="false"
  :mask-closable="true"
  centered
  width="460px"
  @cancel="dismissAlert"
>
  <div class="p-2 text-center">
    <div class="mx-auto w-16 h-16 rounded-full bg-teal-100 dark:bg-teal-900/50 flex items-center justify-center mb-4">
      <MailOutlined class="text-teal-600 dark:text-teal-400 text-3xl" />
    </div>

    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">
      New Contact {{ unreadCount === 1 ? 'Message' : 'Messages' }}
    </h3>

    <p class="text-gray-600 dark:text-gray-400 text-sm mb-6">
      You have
      <span class="font-bold text-teal-600 dark:text-teal-400">{{ unreadCount }}</span>
      unread contact {{ unreadCount === 1 ? 'message' : 'messages' }} waiting for your review.
    </p>

    <div class="flex flex-col gap-2">
      <a-button type="primary" size="large" block @click="goToContacts"
        class="!bg-teal-600 hover:!bg-teal-700 !border-teal-600">
        <template #icon><CheckCircleOutlined /></template>
        View Messages
      </a-button>
      <a-button size="large" block @click="markAllRead">
        Mark All as Read
      </a-button>
      <a-button type="text" block @click="dismissAlert" class="!text-gray-500">
        Remind me later
      </a-button>
    </div>
  </div>
</a-modal>



    <template #header>
      <div class="flex justify-between items-center">
        <div>
          <h2 class="text-2xl font-bold text-gray-800 dark:text-white">
            Dashboard
          </h2>
          <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
            Welcome back, {{ auth?.user?.name }}! Here's what's happening today.
          </p>
        </div>
        <div class="flex gap-3">
          <div class="text-right">
            <div class="text-sm text-gray-500 dark:text-gray-400">
              {{ new Date().toLocaleDateString('en-US', {
                weekday: 'long', year: 'numeric', month: 'long', day:
              'numeric' }) }}
            </div>
          </div>
        </div>
      </div>
    </template>

    <div class="py-4">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-4">
        <div v-if="canViewDashboard">
          <!-- Quick Stats Cards -->
          <StartsCards :stats="stats" />

          <!-- Main Card with Tabs -->
          <div
            class="overflow-hidden bg-white dark:bg-gray-800 shadow-lg rounded-xl border border-gray-100 dark:border-gray-700">
            <div class="p-6">

              <!-- Professional Tabs -->
              <div class="dashboard-tabs">
                <a-tabs v-model:activeKey="activeKey" class="custom-tabs">

                  <a-tab-pane key="1">
                    <template #tab>
                      <div class="flex items-center gap-2">
                        <StarOutlined class="text-teal-500" />
                        <span>Quick Links</span>
                      </div>
                    </template>

                    <div class="mt-6">
                      <div class="flex flex-wrap gap-4">

                        <Card title="Access Control Management" v-if="can('manage access control')"
                          subTitle="Create, edit and delete of Admin Access Control"
                          routeName="admin.rolesAndPermission">
                          <template #icon>
                            <SettingOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Staff Control Management" v-if="can('manage staff access control')"
                          subTitle="Create, edit and delete of Staff Access Control" routeName="staff.index">
                          <template #icon>
                            <SettingOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                         <Card title="Hero profile image" v-if="can('manage staff access control')"
                          subTitle="Update, edit and delete of the Hero section background" routeName="hero-section.index">
                          <template #icon>
                            <SettingOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Accidents Management" v-if="can('manage all accidents')"
                          subTitle="Create, edit & delete all accidents" routeName="accidents.index">
                          <template #icon>
                            <CarOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Announcement Management" v-if="can('manage all announcements')"
                          subTitle="Create, edit & delete announcements" routeName="announcement.index">
                          <template #icon>
                            <UsergroupAddOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Team Member Management" v-if="can('manage management team')"
                          subTitle="Create, edit & delete management team" routeName="management.index">
                          <template #icon>
                            <UsergroupAddOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Job Vacancies Management" v-if="can('manage job vacancies')"
                          subTitle="Create, edit & delete job vacancies" routeName="job.index">
                          <template #icon>
                            <UsergroupAddOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="FAQs Management" v-if="can('manage faqs')" subTitle="Create, edit & delete FAQs"
                          routeName="faq.index">
                          <template #icon>
                            <QuestionCircleOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>
                        
                         <Card title="Contacts Management Deezo" v-if="can('manage contact us')"
                            subTitle="Create, edit & delete Contact messages"
                            routeName="contact.index">
                        <template #icon>
                          <a-badge :count="unreadCount" :offset="[10, -5]">
                            <PhoneFilled style="font-size: 24px; color: #14b8a6;" />
                          </a-badge>
                        </template>
                      </Card>

                        <Card title="News Management" v-if="can('manage all latest news')"
                          subTitle="Create, edit & delete latest news" routeName="news.index">
                          <template #icon>
                            <UsergroupAddOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Press Releases Management" v-if="can('manage all press releases')"
                          subTitle="Create, edit & delete press releases" routeName="press.index">
                          <template #icon>
                            <UsergroupAddOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Regulations Management" v-if="can('manage all national regulations')"
                          subTitle="Create, edit & delete national regulations" routeName="regulations.index">
                          <template #icon>
                            <InboxOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Public Shared Document" v-if="can('manage document repository')"
                          subTitle="Create, edit & delete Document Repository" routeName="document.index">
                          <template #icon>
                            <FolderOpenFilled style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                         <Card title="Private Documents" v-if="can('manage private document repository')"
                          subTitle="Create, edit & delete Private Document Repository" routeName="private-documents.index">
                          <template #icon>
                            <FolderOpenFilled style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                         <Card title="Short Video Uploading" v-if="can('manage short videos')"
                          subTitle="Create, edit & delete short videos" routeName="videos.index">
                          <template #icon>
                            <FolderOpenFilled style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="Trail Audit" v-if="can('manage trail audit')"
                          subTitle="Create, edit & delete Trail Audit" routeName="trail-audit.index">
                          <template #icon>
                            <HistoryOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                        <Card title="My Account" subTitle="Manage your profile and account settings"
                          routeName="profile.edit">
                          <template #icon>
                            <UserAddOutlined style="font-size: 24px; color: #14b8a6;" />
                          </template>
                        </Card>

                      </div>
                    </div>
                  </a-tab-pane>

                  <a-tab-pane key="2" v-if="canViewAnalytics">
                    <template #tab>
                      <div class="flex items-center gap-2">
                        <LineChartOutlined class="text-teal-500" />
                        <span>Analytics & Reports</span>
                      </div>
                    </template>

                    <div class="mt-6">
                      <!-- Chart Insights Header -->
                      <div v-if="chartInsights" class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div
                          class="bg-gradient-to-br from-teal-50 to-emerald-50 dark:from-teal-950/30 dark:to-emerald-950/30 rounded-xl p-4 border border-teal-100 dark:border-teal-800">
                          <div class="flex items-center justify-between">
                            <div>
                              <p class="text-sm text-teal-600 dark:text-teal-400 font-medium">Total Reports</p>
                              <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ chartInsights.total }}
                              </p>
                            </div>
                            <div
                              class="w-10 h-10 bg-teal-100 dark:bg-teal-900/50 rounded-full flex items-center justify-center">
                              <FileTextOutlined class="text-teal-600 dark:text-teal-400 text-xl" />
                            </div>
                          </div>
                        </div>

                        <div
                          class="bg-gradient-to-br from-teal-50 to-emerald-50 dark:from-teal-950/30 dark:to-emerald-950/30 rounded-xl p-4 border border-teal-100 dark:border-teal-800">
                          <div class="flex items-center justify-between">
                            <div>
                              <p class="text-sm text-teal-600 dark:text-teal-400 font-medium">Highest Category</p>
                              <p class="text-xl font-bold text-gray-900 dark:text-white mt-1">{{
                                chartInsights.highest.label
                                }}</p>
                              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ chartInsights.highest.value }}
                                reports ({{ chartInsights.highest.percentage }}%)</p>
                            </div>
                            <div
                              class="w-10 h-10 bg-teal-100 dark:bg-teal-900/50 rounded-full flex items-center justify-center">
                              <RiseOutlined class="text-teal-600 dark:text-teal-400 text-xl" />
                            </div>
                          </div>
                        </div>

                        <div
                          class="bg-gradient-to-br from-teal-50 to-emerald-50 dark:from-teal-950/30 dark:to-emerald-950/30 rounded-xl p-4 border border-teal-100 dark:border-teal-800">
                          <div class="flex items-center justify-between">
                            <div>
                              <p class="text-sm text-teal-600 dark:text-teal-400 font-medium">Reporting Period</p>
                              <p class="text-sm font-medium text-gray-900 dark:text-white mt-1">Year-to-Date</p>
                              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Last updated: {{ new
                                Date().toLocaleDateString() }}</p>
                            </div>
                            <div
                              class="w-10 h-10 bg-teal-100 dark:bg-teal-900/50 rounded-full flex items-center justify-center">
                              <CalendarOutlined class="text-teal-600 dark:text-teal-400 text-xl" />
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Charts Grid -->
                      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Pie Chart Card -->
                        <div
                          class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-md transition-shadow duration-300">
                          <div
                            class="bg-gradient-to-r from-gray-50 to-white dark:from-gray-800 dark:to-gray-800 px-5 py-4 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center justify-between">
                              <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                  <PieChartFilled class="text-teal-500" />
                                  Status Distribution
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Percentage breakdown by
                                  accident
                                  status</p>
                              </div>
                              <div class="flex items-center gap-1 text-xs text-gray-400">
                                <div class="w-2 h-2 bg-teal-500 rounded-full"></div>
                                <span>Pie Chart</span>
                              </div>
                            </div>
                          </div>
                          <div class="p-5">
                            <PieChart :labels="charts.statusLabels" :data="charts.statusData" />
                          </div>
                        </div>

                        <!-- Bar Chart Card -->
                        <div
                          class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden hover:shadow-md transition-shadow duration-300">
                          <div
                            class="bg-gradient-to-r from-gray-50 to-white dark:from-gray-800 dark:to-gray-800 px-5 py-4 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center justify-between">
                              <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                  <BarChartOutlined class="text-teal-500" />
                                  Status Histogram
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Comparative analysis by
                                  accident
                                  status</p>
                              </div>
                              <div class="flex items-center gap-1 text-xs text-gray-400">
                                <div class="w-2 h-2 bg-teal-500 rounded-full"></div>
                                <span>Bar Chart</span>
                              </div>
                            </div>
                          </div>
                          <div class="p-5">
                            <BarChart :labels="charts.statusLabels" :data="charts.statusData" />
                          </div>
                        </div>
                      </div>

                      <!-- Additional Insights -->
                      <div
                        class="mt-6 p-4 bg-teal-50 dark:bg-teal-950/30 rounded-xl border border-teal-100 dark:border-teal-800">
                        <div class="flex items-start gap-3">
                          <InfoCircleFilled class="text-teal-600 dark:text-teal-400 text-lg mt-0.5" />
                          <div>
                            <p class="text-sm font-medium text-teal-800 dark:text-teal-300">Key Insight</p>
                            <p class="text-xs text-teal-700 dark:text-teal-400 mt-1">
                              The data shows that <strong>{{ chartInsights?.highest.label || 'accidents' }}</strong> is
                              the
                              most common accident status,
                              accounting for <strong>{{ chartInsights?.highest.percentage || '0' }}%</strong> of all
                              reported incidents.
                              This suggests a need for targeted safety measures in this category.
                            </p>
                          </div>
                        </div>
                      </div>
                    </div>
                  </a-tab-pane>

                </a-tabs>
              </div>
            </div>
          </div>

          <!-- Additional Info Section -->
          <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div
              class="bg-gradient-to-r from-teal-500 to-emerald-500 rounded-xl p-6 text-white shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
              <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-semibold">System Status</h3>
                <div class="flex items-center gap-2">
                  <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                  <span class="text-xs text-teal-100">Operational</span>
                </div>
              </div>
              <p class="text-teal-100 text-sm mb-4">All systems are running smoothly with no reported issues.</p>
              <div class="flex items-center gap-2">
                <div class="flex-1 h-1.5 bg-teal-600 rounded-full overflow-hidden">
                  <div class="h-full w-[95%] bg-green-400 rounded-full"></div>
                </div>
                <span class="text-xs font-medium">95% uptime</span>
              </div>
            </div>

            <div
              class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all duration-300">
              <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-teal-100 dark:bg-teal-900/50 rounded-full flex items-center justify-center">
                  <QuestionCircleOutlined class="text-teal-600 dark:text-teal-400 text-lg" />
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Quick Tip</h3>
              </div>
              <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">
                Need help with the system? Check out our comprehensive documentation or contact our support team.
              </p>
              <div class="flex gap-3">
                <a href="#"
                  class="text-teal-600 dark:text-teal-400 text-sm font-medium hover:text-teal-700 dark:hover:text-teal-300 transition-colors flex items-center gap-1">
                  View Documentation →
                </a>
                <a href="#"
                  class="text-gray-500 dark:text-gray-500 text-sm font-medium hover:text-gray-700 dark:hover:text-gray-400 transition-colors">
                  Contact Support
                </a>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="bg-white rounded-lg shadow p-10 text-center">
          <InboxOutlined class="text-6xl text-yellow-500 mb-4" />
          <h2 class="text-2xl font-semibold mb-3">
            Account Pending Approval
          </h2>

          <p class="text-gray-600">
            Please wait for the administrator to grant you the appropriate role and
            permissions to access the system.
          </p>

        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
/* Professional Tabs Styling */
.dashboard-tabs :deep(.ant-tabs-nav) {
  margin-bottom: 0;
  border-bottom: 2px solid #e5e7eb;
}

.dark .dashboard-tabs :deep(.ant-tabs-nav) {
  border-bottom-color: #374151;
}

.dashboard-tabs :deep(.ant-tabs-tab) {
  padding: 12px 24px;
  font-size: 0.95rem;
  font-weight: 500;
  transition: all 0.3s;
  margin: 0 4px;
  border-radius: 8px 8px 0 0;
  color: #6b7280;
}

.dark .dashboard-tabs :deep(.ant-tabs-tab) {
  color: #9ca3af;
}

.dashboard-tabs :deep(.ant-tabs-tab:hover) {
  color: #14b8a6;
}

.dashboard-tabs :deep(.ant-tabs-tab-active) {
  color: #14b8a6;
}

.dashboard-tabs :deep(.ant-tabs-tab-active .ant-tabs-tab-btn) {
  color: #14b8a6;
  font-weight: 600;
}

.dashboard-tabs :deep(.ant-tabs-ink-bar) {
  background: linear-gradient(90deg, #14b8a6, #10b981);
  height: 3px;
  border-radius: 3px;
}

.dashboard-tabs :deep(.ant-tabs-tab-btn) {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Custom animations */
@keyframes pulse {

  0%,
  100% {
    opacity: 1;
  }

  50% {
    opacity: 0.5;
  }
}

.animate-pulse {
  animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

/* Chart container enhancements */
:deep(.pie-chart-container),
:deep(.bar-chart-container) {
  min-height: 300px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Responsive adjustments */
@media (max-width: 768px) {
  .dashboard-tabs :deep(.ant-tabs-tab) {
    padding: 8px 12px;
    font-size: 0.85rem;
  }

  .dashboard-tabs :deep(.ant-tabs-tab-btn) {
    gap: 4px;
  }

  .grid {
    gap: 1rem;
  }
}

/* Hover effects for cards */
.bg-white,
.bg-gradient-to-r {
  transition: all 0.3s ease;
}

/* Chart card hover effect */
.chart-card:hover {
  transform: translateY(-2px);
}
</style>

<style>
/* Global styles for Ant Design tabs to match theme */
.ant-tabs-tab-btn {
  transition: color 0.3s;
}

.ant-tabs-tab .anticon {
  font-size: 1rem;
}

/* Dark mode support for tabs */
.dark .ant-tabs-nav::before {
  border-bottom-color: #374151;
}

.dark .ant-tabs-tab {
  color: #9ca3af;
}

.dark .ant-tabs-tab:hover {
  color: #14b8a6;
}

.dark .ant-tabs-tab-active .ant-tabs-tab-btn {
  color: #14b8a6 !important;
}

/* Chart.js canvas styling */
canvas {
  max-height: 300px;
  width: 100% !important;
}
</style>