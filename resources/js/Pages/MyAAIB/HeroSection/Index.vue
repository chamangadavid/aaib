
<script setup>
import { ref, computed, h } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

import {
    Tabs,
    Table,
    Button,
    Modal,
    Input,
    Select,
    Tag,
    message,
    Popconfirm,
    Card,
    Row,
    Col,
    Statistic,
    Empty,
    Image,
    Tooltip,
    Space
} from 'ant-design-vue'

import {
    PlusOutlined,
    EditOutlined,
    DeleteOutlined,
    PictureOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    EyeOutlined,
    UploadOutlined,
    SearchOutlined,
    ReloadOutlined,
    CloudUploadOutlined
} from '@ant-design/icons-vue'

import { watch } from 'vue'

const props = defineProps({
    heroSections: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            current_page: 1,
            last_page: 1,
            total: 0
        })
    },

    stats: {
        type: Object,
        default: () => ({
            total: 0,
            published: 0,
            unpublished: 0
        })
    }
})

// --------------------------------------------------
// STATE
// --------------------------------------------------

const modalVisible = ref(false)
const selectedHero = ref(null)
const fileInput = ref(null)
const imagePreview = ref(null)
const searchQuery = ref('')
const activeTab = ref('all')

// --------------------------------------------------
// FORM
// --------------------------------------------------

const form = useForm({
    title: '',
    alt_text: '',
    description: '',
    image: null,
    sort_order: 0,
    is_active: true
})

// --------------------------------------------------
// TABLE COLUMNS
// --------------------------------------------------

const columns = [
    {
        title: 'IMAGE',
        key: 'image',
        width: 120
    },
    {
        title: 'TITLE',
        dataIndex: 'title',
        key: 'title'
    },
    {
        title: 'DESCRIPTION',
        dataIndex: 'description',
        key: 'description'
    },
    {
        title: 'ORDER',
        dataIndex: 'sort_order',
        key: 'sort_order',
        width: 90
    },
    {
        title: 'STATUS',
        key: 'status',
        width: 130
    },
    {
        title: 'DATE ADDED',
        dataIndex: 'created_at',
        key: 'created_at',
        width: 150
    },
    {
        title: 'ACTIONS',
        key: 'actions',
        width: 150
    }
]

// --------------------------------------------------
// COMPUTED
// --------------------------------------------------

const heroImages = computed(() => props.heroSections?.data ?? [])

const paginationLinks = computed(() => props.heroSections?.links ?? [])

const hasImages = computed(() => heroImages.value.length > 0)

const tabItems = computed(() => [
    {
        key: 'all',
        label: `All Images (${props.stats.total ?? 0})`
    },
    {
        key: 'published',
        label: `Published (${props.stats.published ?? 0})`
    },
    {
        key: 'unpublished',
        label: `Unpublished (${props.stats.unpublished ?? 0})`
    }
])

// --------------------------------------------------
// MODAL FUNCTIONS
// --------------------------------------------------

const openCreateModal = () => {
    selectedHero.value = null

    form.reset()
    form.clearErrors()

    form.title = ''
    form.alt_text = ''
    form.description = ''
    form.image = null
    form.sort_order = props.stats.total ?? 0
    form.is_active = true

    imagePreview.value = null
    modalVisible.value = true
}

const openEditModal = (hero) => {
    selectedHero.value = hero

    form.clearErrors()

    form.title = hero.title ?? ''
    form.alt_text = hero.alt_text ?? ''
    form.description = hero.description ?? ''
    form.image = null
    form.sort_order = hero.sort_order ?? 0
    form.is_active = Boolean(hero.is_active)

    imagePreview.value = hero.image_url ?? null

    modalVisible.value = true
}

const closeModal = () => {
    if (form.processing) return

    modalVisible.value = false
    selectedHero.value = null
    imagePreview.value = null

    form.reset()
    form.clearErrors()
}

// --------------------------------------------------
// IMAGE UPLOAD
// --------------------------------------------------

const triggerFileInput = () => {
    fileInput.value?.click()
}

const handleImageChange = (event) => {
    const file = event.target.files?.[0]

    if (!file) return

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ]

    if (!allowedTypes.includes(file.type)) {
        message.error('Please select a JPG, PNG or WEBP image.')
        event.target.value = ''
        return
    }

    if (file.size > 5 * 1024 * 1024) {
        message.error('Image size must not exceed 5MB.')
        event.target.value = ''
        return
    }

    form.image = file

    if (imagePreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(imagePreview.value)
    }

    imagePreview.value = URL.createObjectURL(file)
    form.clearErrors('image')
}

// --------------------------------------------------
// SAVE HERO IMAGE
// --------------------------------------------------

const submitForm = () => {
    if (!form.title.trim()) {
        message.warning('Please enter the image title.')
        return
    }

    if (!selectedHero.value && !form.image) {
        message.warning('Please select an image to upload.')
        return
    }

    const isEditing = Boolean(selectedHero.value)

    const url = isEditing
        ? route('hero-section.update', selectedHero.value.id)
        : route('hero-section.store')

    form.post(url, {
        forceFormData: true,
        preserveScroll: true,

        onSuccess: () => {
            modalVisible.value = false
            selectedHero.value = null
            imagePreview.value = null

            form.reset()
            form.clearErrors()

            message.success(
                isEditing
                    ? 'Hero image updated successfully.'
                    : 'Hero image added successfully.'
            )
        },

        onError: (errors) => {
            const firstError = Object.values(errors)[0]

            message.error(
                firstError || 'Unable to save the hero image.'
            )
        }
    })
}

// --------------------------------------------------
// DELETE HERO IMAGE
// --------------------------------------------------

const deleteHero = (id) => {
    router.delete(route('hero-section.destroy', id), {
        preserveScroll: true,

        onSuccess: () => {
            message.success('Hero image deleted successfully.')
        },

        onError: () => {
            message.error('Unable to delete the hero image.')
        }
    })
}

// --------------------------------------------------
// FILTERS
// --------------------------------------------------

let searchTimeout = null

watch([searchQuery, activeTab], () => {
    clearTimeout(searchTimeout)

    searchTimeout = setTimeout(() => {
        router.get(
            route('hero-section.index'),
            {
                search: searchQuery.value,
                status: activeTab.value
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true
            }
        )
    }, 400)
})

// --------------------------------------------------
// PAGINATION
// --------------------------------------------------

const goToPage = (url) => {
    if (!url) return

    router.visit(url, {
        preserveScroll: true,
        preserveState: true
    })
}

// --------------------------------------------------
// HELPERS
// --------------------------------------------------

const formatDate = (date) => {
    if (!date) return '—'

    return new Date(date).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    })
}

const refreshPage = () => {
    router.reload({
        preserveScroll: true
    })
}
</script>

<template>
    <Head title="Hero Section Management" />

    <AuthenticatedLayout>
        <div class="hero-page">

            <!-- PAGE HEADER -->
            <div class="page-header">
                <div>
                    <div class="page-eyebrow">
                        MY AAIB / WEBSITE CONTENT
                    </div>

                    <h1>Hero Section Management</h1>

                    <p>
                        Manage the images displayed in the website's
                        homepage background slideshow.
                    </p>
                </div>

                <div class="header-actions">
                    <Button
                        @click="refreshPage"
                        class="refresh-button"
                    >
                        <ReloadOutlined />
                        Refresh
                    </Button>

                    <Button
                        type="primary"
                        @click="openCreateModal"
                    >
                        <PlusOutlined />
                        Add New Photo
                    </Button>
                </div>
            </div>

            <!-- STATISTICS -->
            <Row :gutter="[16, 16]" class="statistics-row">
                <Col :xs="24" :sm="12" :lg="8">
                    <Card class="stat-card">
                        <Statistic
                            title="Total Images"
                            :value="stats.total"
                        >
                            <template #prefix>
                                <PictureOutlined class="stat-icon blue" />
                            </template>
                        </Statistic>
                        <div class="stat-description">
                            All uploaded hero images
                        </div>
                    </Card>
                </Col>

                <Col :xs="24" :sm="12" :lg="8">
                    <Card class="stat-card">
                        <Statistic
                            title="Published Images"
                            :value="stats.published"
                        >
                            <template #prefix>
                                <CheckCircleOutlined class="stat-icon green" />
                            </template>
                        </Statistic>
                        <div class="stat-description">
                            Currently visible on the website
                        </div>
                    </Card>
                </Col>

                <Col :xs="24" :sm="12" :lg="8">
                    <Card class="stat-card">
                        <Statistic
                            title="Unpublished Images"
                            :value="stats.unpublished"
                        >
                            <template #prefix>
                                <CloseCircleOutlined class="stat-icon orange" />
                            </template>
                        </Statistic>
                        <div class="stat-description">
                            Hidden from the public website
                        </div>
                    </Card>
                </Col>
            </Row>

            <!-- MAIN CONTENT -->
            <Card class="content-card">

                <div class="content-heading">
                    <div>
                        <h2>Homepage Background Images</h2>
                        <p>
                            Upload and arrange the images used in the
                            homepage slideshow.
                        </p>
                    </div>
                </div>

                <!-- SEARCH AND FILTER -->
                <div class="toolbar">

                    <div class="search-container">
                        <Input
                            v-model:value="searchQuery"
                            placeholder="Search hero images..."
                            allow-clear
                        >
                            <template #prefix>
                                <SearchOutlined />
                            </template>
                        </Input>
                    </div>

                    <div class="filter-container">
                        <Select
                            v-model:value="activeTab"
                            :options="[
                                { value: 'all', label: 'All Images' },
                                { value: 'published', label: 'Published' },
                                { value: 'unpublished', label: 'Unpublished' }
                            ]"
                            class="status-filter"
                        />
                    </div>

                </div>

                <!-- IMAGE TABLE -->
                <Table
                    :columns="columns"
                    :data-source="heroImages"
                    :pagination="false"
                    :row-key="record => record.id"
                    :scroll="{ x: 850 }"
                    class="hero-table"
                >
                    <template #bodyCell="{ column, record }">

                        <!-- IMAGE -->
                        <template v-if="column.key === 'image'">
                            <Image
                                :src="record.image_url"
                                :alt="record.alt_text || record.title"
                                :width="85"
                                :height="58"
                                class="table-image"
                                fallback="/assets/placeholder.png"
                            />
                        </template>

                        <!-- TITLE -->
                       <template v-else-if="column.key === 'title'">
                            <div class="title-cell">
                                <Tooltip :title="record.title">
                                    <strong class="trimmed-title">
                                        {{ record.title || 'Untitled Image' }}
                                    </strong>
                                </Tooltip>

                                <Tooltip :title="record.alt_text">
                                    <small class="trimmed-text">
                                        {{ record.alt_text || 'No alternative text' }}
                                    </small>
                                </Tooltip>
                            </div>
                        </template>

                        <!-- DESCRIPTION -->
                       <template v-else-if="column.key === 'description'">
                            <Tooltip :title="record.description">
                                <span class="trimmed-description">
                                    {{ record.description || 'No description' }}
                                </span>
                            </Tooltip>
                        </template>

                        <!-- STATUS -->
                        <template v-else-if="column.key === 'status'">
                            <Tag
                                v-if="record.is_active"
                                color="success"
                            >
                                <CheckCircleOutlined />
                                Published
                            </Tag>

                            <Tag v-else color="default">
                                <CloseCircleOutlined />
                                Unpublished
                            </Tag>
                        </template>

                        <!-- DATE -->
                        <template v-else-if="column.key === 'created_at'">
                            {{ formatDate(record.created_at) }}
                        </template>

                        <!-- ACTIONS -->
                        <template v-else-if="column.key === 'actions'">
                            <Space>

                                <Tooltip title="Edit image">
                                    <Button
                                        type="text"
                                        class="edit-action"
                                        @click="openEditModal(record)"
                                    >
                                        <EditOutlined />
                                    </Button>
                                </Tooltip>

                                <Popconfirm
                                    title="Delete this hero image?"
                                    description="This action cannot be undone."
                                    ok-text="Yes, Delete"
                                    cancel-text="Cancel"
                                    ok-type="danger"
                                    @confirm="deleteHero(record.id)"
                                >
                                    <Tooltip title="Delete image">
                                        <Button
                                            type="text"
                                            danger
                                        >
                                            <DeleteOutlined />
                                        </Button>
                                    </Tooltip>
                                </Popconfirm>

                            </Space>
                        </template>

                    </template>

                    <!-- EMPTY STATE -->
                    <template #emptyText>
                        <Empty
                            description="No hero images found"
                        >
                            <Button
                                type="primary"
                                @click="openCreateModal"
                            >
                                <PlusOutlined />
                                Add Your First Image
                            </Button>
                        </Empty>
                    </template>

                </Table>

                <!-- PAGINATION -->
                <div
                    v-if="paginationLinks.length > 3"
                    class="pagination-container"
                >
                    <div class="pagination-info">
                        Showing
                        {{ heroSections.from ?? 0 }}
                        to
                        {{ heroSections.to ?? 0 }}
                        of
                        {{ heroSections.total ?? 0 }}
                        images
                    </div>

                    <div class="pagination-buttons">
                        <Button
                            v-for="(link, index) in paginationLinks"
                            :key="index"
                            size="small"
                            :type="link.active ? 'primary' : 'default'"
                            :disabled="!link.url"
                            @click="goToPage(link.url)"
                        >
                            <span v-html="link.label"></span>
                        </Button>
                    </div>
                </div>

            </Card>

        </div>

        <!-- CREATE / EDIT MODAL -->
        <Modal
            v-model:open="modalVisible"
            :title="selectedHero ? 'Edit Hero Image' : 'Add New Hero Image'"
            :confirm-loading="form.processing"
            :ok-text="selectedHero ? 'Save Changes' : 'Upload Image'"
            cancel-text="Cancel"
            :width="650"
            :mask-closable="!form.processing"
            :closable="!form.processing"
            @ok="submitForm"
            @cancel="closeModal"
        >

            <div class="modal-content">

                <!-- IMAGE UPLOAD -->
                <div class="form-group">
                    <label>
                        Hero Image
                        <span class="required">*</span>
                    </label>

                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden-file-input"
                        @change="handleImageChange"
                    />

                    <div
                        class="upload-area"
                        @click="triggerFileInput"
                    >
                        <template v-if="imagePreview">
                            <img
                                :src="imagePreview"
                                alt="Hero image preview"
                                class="image-preview"
                            />

                            <div class="preview-overlay">
                                <UploadOutlined />
                                Change Image
                            </div>
                        </template>

                        <template v-else>
                            <CloudUploadOutlined class="upload-icon" />

                            <strong>Click to upload an image</strong>

                            <span>
                                JPG, PNG or WEBP. Maximum size 5MB.
                            </span>
                        </template>
                    </div>

                    <div v-if="form.errors.image" class="field-error">
                        {{ form.errors.image }}
                    </div>
                </div>

                <!-- TITLE -->
                <div class="form-group">
                    <label>
                        Image Title
                        <span class="required">*</span>
                    </label>

                    <Input
                        v-model:value="form.title"
                        placeholder="Enter image title"
                        :maxlength="255"
                        show-count
                    />

                    <div v-if="form.errors.title" class="field-error">
                        {{ form.errors.title }}
                    </div>
                </div>

                <!-- ALT TEXT -->
                <div class="form-group">
                    <label>Alternative Text</label>

                    <Input
                        v-model:value="form.alt_text"
                        placeholder="Describe the image for accessibility"
                    />

                    <div v-if="form.errors.alt_text" class="field-error">
                        {{ form.errors.alt_text }}
                    </div>
                </div>

                <!-- DESCRIPTION -->
                <div class="form-group">
                    <label>Description</label>

                    <Input.TextArea
                        v-model:value="form.description"
                        placeholder="Enter a short image description"
                        :rows="3"
                        :maxlength="1000"
                        show-count
                    />

                    <div v-if="form.errors.description" class="field-error">
                        {{ form.errors.description }}
                    </div>
                </div>

                <!-- SORT ORDER -->
                <div class="form-group">
                    <label>Display Order</label>

                    <Input
                        v-model:value="form.sort_order"
                        type="number"
                        min="0"
                        placeholder="0"
                    />

                    <div class="field-hint">
                        Images with lower numbers appear first.
                    </div>

                    <div v-if="form.errors.sort_order" class="field-error">
                        {{ form.errors.sort_order }}
                    </div>
                </div>

                <!-- STATUS -->
                <div class="form-group">
                    <label>Publication Status</label>

                    <Select
                        v-model:value="form.is_active"
                        class="full-width"
                        :options="[
                            { value: true, label: 'Published - Visible on website' },
                            { value: false, label: 'Unpublished - Hidden from website' }
                        ]"
                    />

                    <div v-if="form.errors.is_active" class="field-error">
                        {{ form.errors.is_active }}
                    </div>
                </div>

            </div>

            <template #footer>
                <div class="modal-footer">
                    <Button
                        @click="closeModal"
                        :disabled="form.processing"
                    >
                        Cancel
                    </Button>

                    <Button
                        type="primary"
                        :loading="form.processing"
                        @click="submitForm"
                    >
                        <template v-if="selectedHero">
                            <EditOutlined />
                            Save Changes
                        </template>

                        <template v-else>
                            <UploadOutlined />
                            Upload Image
                        </template>
                    </Button>
                </div>
            </template>

        </Modal>

    </AuthenticatedLayout>
</template>

<style scoped>
.hero-page {
    padding: 24px;
    max-width: 1600px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.page-eyebrow {
    color: #1677ff;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 8px;
}

.page-header h1 {
    font-size: 27px;
    font-weight: 700;
    color: #111827;
    margin: 0 0 7px;
}

.page-header p {
    color: #6b7280;
    font-size: 14px;
    margin: 0;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.refresh-button {
    display: flex;
    align-items: center;
    gap: 7px;
}

.statistics-row {
    margin-bottom: 24px;
}

.stat-card {
    border-radius: 10px;
    height: 100%;
}

.stat-card :deep(.ant-card-body) {
    padding: 20px;
}

.stat-icon {
    font-size: 21px;
    margin-right: 5px;
}

.stat-icon.blue {
    color: #1677ff;
}

.stat-icon.green {
    color: #16a34a;
}

.stat-icon.orange {
    color: #d97706;
}

.stat-description {
    color: #9ca3af;
    font-size: 12px;
    margin-top: 8px;
}

.content-card {
    border-radius: 10px;
}

.content-heading {
    display: flex;
    justify-content: space-between;
    margin-bottom: 22px;
}

.content-heading h2 {
    font-size: 17px;
    font-weight: 700;
    margin: 0 0 5px;
    color: #111827;
}

.content-heading p {
    color: #6b7280;
    font-size: 13px;
    margin: 0;
}

.toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 20px;
}

.search-container {
    width: 320px;
    max-width: 100%;
}

.filter-container {
    width: 180px;
}

.status-filter {
    width: 100%;
}

.hero-table :deep(.ant-table-thead > tr > th) {
    background: #f9fafb;
    color: #6b7280;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .5px;
}

.table-image {
    object-fit: cover;
    border-radius: 6px;
}

.title-cell {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.title-cell strong {
    color: #111827;
    font-size: 13px;
}

.title-cell small {
    color: #9ca3af;
    font-size: 11px;
}

.description-cell {
    color: #6b7280;
    font-size: 12px;
}

.edit-action {
    color: #1677ff;
}

.pagination-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 22px;
}

.pagination-info {
    color: #6b7280;
    font-size: 12px;
}

.pagination-buttons {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.modal-content {
    padding-top: 12px;
}

.form-group {
    margin-bottom: 19px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
}

.required {
    color: #dc2626;
}

.full-width {
    width: 100%;
}

.hidden-file-input {
    display: none;
}

.upload-area {
    position: relative;
    min-height: 190px;
    border: 2px dashed #d1d5db;
    border-radius: 9px;
    background: #f9fafb;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 9px;
    cursor: pointer;
    overflow: hidden;
    transition: .2s ease;
}

.upload-area:hover {
    border-color: #1677ff;
    background: #f0f7ff;
}

.upload-icon {
    font-size: 35px;
    color: #1677ff;
}

.upload-area strong {
    color: #374151;
    font-size: 13px;
}

.upload-area span {
    color: #9ca3af;
    font-size: 11px;
}

.image-preview {
    width: 100%;
    height: 220px;
    object-fit: contain;
    background: #f3f4f6;
}

.preview-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 11px;
    color: white;
    background: rgba(17, 24, 39, .75);
    text-align: center;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}

.field-error {
    color: #dc2626;
    font-size: 12px;
    margin-top: 5px;
}

.field-hint {
    color: #9ca3af;
    font-size: 11px;
    margin-top: 5px;
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

@media (max-width: 768px) {
    .hero-page {
        padding: 15px;
    }

    .page-header {
        flex-direction: column;
    }

    .page-header h1 {
        font-size: 22px;
    }

    .header-actions {
        width: 100%;
    }

    .header-actions button {
        flex: 1;
    }

    .toolbar {
        flex-direction: column;
        align-items: stretch;
    }

    .search-container,
    .filter-container {
        width: 100%;
    }

    .pagination-container {
        align-items: flex-start;
        flex-direction: column;
    }
}

/* Trimmed table text */
.trimmed-title {
    display: block;
    max-width: 220px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.trimmed-text {
    display: block;
    max-width: 220px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: #9ca3af;
}

.trimmed-description {
    display: block;
    max-width: 250px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: #6b7280;
    font-size: 12px;
}
</style>
