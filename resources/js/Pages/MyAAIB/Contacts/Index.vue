<!-- resources/js/Pages/MyAAIB/Contacts/Index.vue -->
<!-- resources/js/Pages/MyAAIB/Contacts/Index.vue -->
<script setup>
import { ref, onMounted, onUnmounted, h, computed } from 'vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {
  Table, Button, Popconfirm, message, Input, Tag, Space, Tooltip, Badge,
} from 'ant-design-vue';
import {
  SearchOutlined, DeleteOutlined, EyeOutlined, ReloadOutlined,
  CheckCircleOutlined, MailOutlined, InboxOutlined,
} from '@ant-design/icons-vue';
import ViewContactModal from '@/Components/Contact/ViewContactModal.vue';
import axios from 'axios';
import { debounce } from 'lodash';

const page = usePage();

const contacts = ref([]);
const loading = ref(false);
const showContactModal = ref(false);
const selectedContact = ref(null);
const searchTerm = ref('');
const unreadCount = ref(page.props.unreadContacts ?? 0);

let pollTimer = null;

/* ---------- Fetch ---------- */
const fetchContacts = async (search = '', silent = false) => {
  if (!silent) loading.value = true;
  try {
    const res = await axios.get('/contacts', { params: { search } });
    contacts.value = res.data.contacts;
    unreadCount.value = res.data.unread_count ?? 0;
  } catch (e) {
    console.error(e);
    message.error('Failed to fetch contacts');
  } finally {
    if (!silent) loading.value = false;
  }
};

const handleSearch = debounce(() => fetchContacts(searchTerm.value), 500);

/* ---------- Read state ---------- */
const markAsRead = async (id) => {
  try {
    const res = await axios.post(`/contacts/${id}/mark-as-read`);
    unreadCount.value = res.data.unread_count;

    const c = contacts.value.find(x => x.id === id);
    if (c) { c.is_read = true; c.read_at = new Date().toISOString(); }
  } catch (e) {
    console.error(e);
  }
};

const markAllAsRead = async () => {
  if (!unreadCount.value) return;
  try {
    const res = await axios.post('/contacts/mark-all-as-read');
    unreadCount.value = res.data.unread_count;
    contacts.value.forEach(c => { c.is_read = true; c.read_at = new Date().toISOString(); });
    message.success('All messages marked as read');
  } catch (e) {
    message.error('Failed to update messages');
  }
};

/* ---------- Actions ---------- */
const viewContact = (contact) => {
  selectedContact.value = contact;
  showContactModal.value = true;

  if (!contact.is_read) markAsRead(contact.id);
};

const deleteContact = async (id) => {
  try {
    await axios.delete(`/contacts/${id}`);
    message.success('Contact deleted');
    fetchContacts(searchTerm.value);
  } catch (e) {
    message.error('Failed to delete contact');
  }
};

const refreshContacts = () => {
  searchTerm.value = '';
  fetchContacts('');
  message.success('Contacts refreshed');
};

/* ---------- Display helpers ---------- */
const getSubjectColor = (subject) => {
  const s = (subject || '').toLowerCase();
  if (s.includes('urgent') || s.includes('emergency')) return 'red';
  if (s.includes('complaint')) return 'orange';
  if (s.includes('inquiry') || s.includes('question')) return 'blue';
  if (s.includes('feedback')) return 'green';
  return 'teal';
};

const formatDate = (date) => {
  if (!date) return 'N/A';
  return new Date(date).toLocaleDateString('en-US', {
    month: 'short', day: 'numeric', year: 'numeric',
  });
};

const relativeTime = (date) => {
  if (!date) return '';
  const diff = (Date.now() - new Date(date).getTime()) / 1000;
  if (diff < 60) return 'just now';
  if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
  if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;
  return formatDate(date);
};

/* ---------- Polling ---------- */
onMounted(() => {
  fetchContacts();
  pollTimer = setInterval(() => fetchContacts(searchTerm.value, true), 60000);
});
onUnmounted(() => clearInterval(pollTimer));

/* ---------- Columns ---------- */
const columns = [
  {
    title: '',
    key: 'status',
    width: 44,
    align: 'center',
    customRender: ({ record }) =>
      !record.is_read
        ? h('span', {
            class: 'inline-block w-2.5 h-2.5 rounded-full bg-teal-500 shadow-sm',
            title: 'Unread',
          })
        : null,
  },
  {
    title: 'Full Name',
    dataIndex: 'name',
    key: 'name',
    sorter: (a, b) => a.name.localeCompare(b.name),
    width: '18%',
    customRender: ({ text, record }) =>
      h('span', { class: record.is_read ? 'text-gray-700' : 'font-semibold text-gray-900' }, text),
  },
  {
    title: 'Email',
    dataIndex: 'email',
    key: 'email',
    width: '22%',
    customRender: ({ text }) => h('span', { class: 'text-gray-600 text-sm' }, text),
  },
  {
    title: 'Subject',
    dataIndex: 'subject',
    key: 'subject',
    width: '18%',
    customRender: ({ text }) => h(Tag, { color: getSubjectColor(text) }, text),
  },
  {
    title: 'Received',
    dataIndex: 'created_at',
    key: 'created_at',
    width: '14%',
    customRender: ({ text }) =>
      h(Tooltip, { title: formatDate(text) }, { default: () => relativeTime(text) }),
  },
  {
    title: 'Actions',
    key: 'actions',
    width: '14%',
    align: 'center',
    customRender: ({ record }) =>
      h(Space, { size: 'small' }, [
        h(Tooltip, { title: 'View Details' }, {
          default: () =>
            h(Button, {
              type: 'link', size: 'small',
              icon: h(EyeOutlined),
              onClick: () => viewContact(record),
            }),
        }),
        h(Popconfirm, {
          title: 'Delete this contact?',
          onConfirm: () => deleteContact(record.id),
          okText: 'Yes', cancelText: 'No', okType: 'danger',
        }, {
          default: () =>
            h(Tooltip, { title: 'Delete Contact', color: 'red' }, {
              default: () =>
                h(Button, {
                  type: 'link', danger: true, size: 'small',
                  icon: h(DeleteOutlined),
                }),
            }),
        }),
      ]),
  },
];
</script>

<template>
  <Head title="Contact Messages" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex items-center gap-3">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
          Contact Messages
        </h2>
        <Badge
          v-if="unreadCount"
          :count="unreadCount"
          :overflow-count="99"
          class="ml-1"
        />
      </div>
    </template>

    <div class="py-12">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="bg-white p-4 shadow sm:rounded-lg sm:p-8">

          <!-- Header -->
          <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
              <h3 class="text-lg font-medium text-gray-900">All Contact Messages</h3>
              <p class="text-sm text-gray-500 mt-1">
                Manage and respond to customer inquiries
              </p>
            </div>

            <!-- Stats -->
            <div class="flex flex-wrap items-center gap-3">
              <div class="bg-teal-50 text-teal-700 px-3 py-1 rounded-full text-sm font-medium">
                Total: {{ contacts.length }}
              </div>
              <div
                v-if="unreadCount"
                class="bg-rose-50 text-rose-700 px-3 py-1 rounded-full text-sm font-medium flex items-center gap-1.5"
              >
                <MailOutlined />
                Unread: {{ unreadCount }}
              </div>
              <div
                v-else
                class="bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full text-sm font-medium flex items-center gap-1.5"
              >
                <CheckCircleOutlined />
                All caught up
              </div>
            </div>
          </div>

          <!-- Search / Actions -->
          <div class="flex flex-col sm:flex-row justify-end items-stretch sm:items-center gap-3 mb-6">
            <div class="relative w-full sm:w-80">
              <div class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                <SearchOutlined />
              </div>
              <Input
                v-model:value="searchTerm"
                placeholder="Search by name, email, or subject..."
                class="pl-9 pr-10 py-2 rounded-lg border-gray-200 focus:border-teal-500 focus:ring-teal-500"
                allowClear
                @input="handleSearch"
              />
            </div>

            <Button
              v-if="unreadCount"
              type="primary"
              class="!bg-teal-600 !border-teal-600"
              @click="markAllAsRead"
            >
              <CheckCircleOutlined /> Mark All as Read
            </Button>

            <Button
              @click="refreshContacts"
              class="border-gray-200 hover:border-teal-500 hover:text-teal-600"
              :loading="loading"
            >
              <ReloadOutlined /> Refresh
            </Button>
          </div>

          <!-- Table -->
          <div class="overflow-x-auto">
            <a-table
              :dataSource="contacts"
              :loading="loading"
              rowKey="id"
              :pagination="{
                pageSize: 10,
                showSizeChanger: true,
                showTotal: (total) => `Total ${total} items`,
              }"
              :columns="columns"
              :scroll="{ x: 768 }"
              class="contacts-table"
              :rowClassName="(record) => record.is_read ? '' : 'bg-teal-50/40 font-medium'"
            >
              <template #emptyText>
                <div class="py-12 text-center">
                  <InboxOutlined class="text-6xl text-gray-300 mb-4" />
                  <p class="text-gray-500 text-lg mb-2">No messages found</p>
                  <p class="text-gray-400 text-sm">
                    {{ searchTerm ? 'Try adjusting your search criteria' : 'Contact messages will appear here' }}
                  </p>
                  <Button v-if="searchTerm" type="link" @click="searchTerm = ''; fetchContacts('')" class="mt-3">
                    Clear search
                  </Button>
                </div>
              </template>
            </a-table>
          </div>
        </div>
      </div>
    </div>

    <ViewContactModal
      :visible="showContactModal"
      :contact="selectedContact"
      @update:visible="showContactModal = $event"
    />
  </AuthenticatedLayout>
</template>


<style scoped>
/* Professional Search Input Styling */
:deep(.ant-input-affix-wrapper) {
    border-radius: 0.5rem;
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}

:deep(.ant-input-affix-wrapper:hover) {
    border-color: #14b8a6;
}

:deep(.ant-input-affix-wrapper:focus),
:deep(.ant-input-affix-wrapper-focused) {
    border-color: #14b8a6;
    box-shadow: 0 0 0 2px rgba(20, 184, 166, 0.1);
}

:deep(.ant-input) {
    font-size: 0.875rem;
}

/* Table Styling */
:deep(.ant-table) {
    border-radius: 0.5rem;
    overflow: hidden;
}

:deep(.ant-table-thead > tr > th) {
    background-color: #f8fafc;
    font-weight: 600;
    color: #1f2937;
    font-size: 0.875rem;
    border-bottom: 2px solid #e2e8f0;
    padding: 12px 16px;
}

:deep(.ant-table-tbody > tr > td) {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
}

:deep(.ant-table-tbody > tr:hover > td) {
    background-color: #f8fafc !important;
}

/* Button Styling */
:deep(.ant-btn) {
    border-radius: 0.5rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

:deep(.ant-btn-link) {
    padding: 4px 12px;
    height: auto;
}

:deep(.ant-btn-link:hover) {
    transform: translateY(-1px);
}

:deep(.ant-btn-primary) {
    background: linear-gradient(135deg, #14b8a6 0%, #10b981 100%);
    border: none;
}

:deep(.ant-btn-primary:hover) {
    background: linear-gradient(135deg, #0d9488 0%, #059669 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(20, 184, 166, 0.3);
}

/* Tag Styling */
:deep(.ant-tag) {
    border-radius: 1rem;
    padding: 2px 10px;
    font-size: 0.75rem;
    font-weight: 500;
    border: none;
}

/* Pagination Styling */
:deep(.ant-pagination) {
    margin-top: 16px;
}

:deep(.ant-pagination-item-active) {
    background: linear-gradient(135deg, #14b8a6 0%, #10b981 100%);
    border-color: transparent;
}

:deep(.ant-pagination-item-active a) {
    color: white;
}

:deep(.ant-pagination-item-active:hover) {
    background: linear-gradient(135deg, #0d9488 0%, #059669 100%);
}

:deep(.ant-pagination-item:hover) {
    border-color: #14b8a6;
}

:deep(.ant-pagination-item:hover a) {
    color: #14b8a6;
}

/* Empty State Styling */
:deep(.ant-empty) {
    margin: 40px 0;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    :deep(.ant-table-thead > tr > th) {
        padding: 8px 12px;
        font-size: 0.75rem;
    }
    
    :deep(.ant-table-tbody > tr > td) {
        padding: 8px 12px;
        font-size: 0.8125rem;
    }
    
    :deep(.ant-btn-link) {
        padding: 2px 8px;
    }
    
    :deep(.ant-tag) {
        font-size: 0.6875rem;
        padding: 2px 8px;
    }
}

/* Animation for refresh button */
:deep(.ant-btn) {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

:deep(.ant-btn:active) {
    transform: scale(0.98);
}

/* Custom scrollbar for table */
.overflow-x-auto::-webkit-scrollbar {
    height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #14b8a6, #10b981);
    border-radius: 10px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #0d9488, #059669);
}

/* Stats badge styling */
.bg-teal-50 {
    background-color: #f0fdfa;
    border: 1px solid #99f6e4;
}

/* Search input custom styling */
input::placeholder {
    color: #9ca3af;
    font-size: 0.8125rem;
}


:deep(.ant-table-tbody > tr.bg-teal-50\/40 > td) {
  background-color: #f0fdfa;
}
:deep(.ant-table-tbody > tr.bg-teal-50\/40:hover > td) {
  background-color: #ccfbf1 !important;
}
</style>

