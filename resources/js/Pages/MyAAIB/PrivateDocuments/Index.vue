<!-- resources/js/Pages/MyAAIB/PrivateDocuments/Index.vue -->

<script setup>
import { ref, onMounted, computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { DeleteOutlined, EditOutlined, EyeOutlined, DownloadOutlined, PlusOutlined } from '@ant-design/icons-vue';

const folders = ref([])
const files = ref([])
const selectedFolder = ref(null)
const createFolderModal = ref(false)
const folderName = ref('')
const loading = ref(false)
const renameFolderModal = ref(false)
const editingFolder = ref(null)
const newFolderName = ref('')
const renameFileModal = ref(false)
const editingFile = ref(null)
const newFileName = ref('')

const search = ref('')
const uploadProgress = ref(0)

const loadFolders = async () => {
    loading.value = true
    try {
        const response = await axios.get('/private-document-repository/folders')
        folders.value = response.data
    } catch {
        message.error('Failed to load folders.')
    } finally {
        loading.value = false
    }

}

const createFolder = async () => {
    if (!folderName.value) {
        message.warning('Folder name is required.')
        return
    }
    try {
        await axios.post('/private-document-repository/folder', {
            name: folderName.value
        }
        )

        message.success('Folder created successfully.')
        folderName.value = ''
        createFolderModal.value = false
        loadFolders()

    } catch {
        message.error('Unable to create folder.')
    }

}

const openFolder = async (folder) => {

    selectedFolder.value = folder
    const response = await axios.get(`/private-document-repository/folder/${folder.id}`)
    files.value = response.data

}

const goBack = () => {
    selectedFolder.value = null
    files.value = []
}

const uploadFile = async ({ file }) => {

    const formData = new FormData()
    formData.append('folder_id', selectedFolder.value.id)
    formData.append('file', file)

    try {
        // await axios.post('/private-document-repository/upload', formData, {
        //     headers: {
        //         'Content-Type': 'multipart/form-data'
        //     }
        // }
        // )
        await axios.post(
            '/private-document-repository/upload',
            formData,
            {
                headers: {
                    'Content-Type': 'multipart/form-data'
                },

                onUploadProgress(progressEvent) {

                    uploadProgress.value = Math.round(

                        (progressEvent.loaded * 100) /
                        progressEvent.total

                    )

                }

            }
        )
        // message.success('Upload successful.')
        // openFolder(selectedFolder.value)

        uploadProgress.value = 100

        message.success("Upload successful.")

        await openFolder(selectedFolder.value)

        setTimeout(() => {

            uploadProgress.value = 0

        }, 800)

    }


    catch {

        uploadProgress.value = 0

        message.error("Upload failed.")

    }

}

const preview = (file) => {
    window.open(`/private-document-repository/preview/${file.id}`, '_blank')
}

const download = (file) => {
    window.open(`/private-document-repository/download/${file.id}`)
}

const deleteFile = async (file) => {
    try {
        await axios.delete(`/private-document-repository/file/${file.id}`)
        message.success('File deleted.')
        openFolder(selectedFolder.value)
    } catch {
        message.error('Unable to delete file.')
    }
}

const deleteFolder = async (folder) => {
    try {
        await axios.delete(`/private-document-repository/folder/${folder.id}`)
        message.success('Folder deleted.')
        loadFolders()
    } catch (error) {
        message.error(error.response?.data?.message ?? 'Unable to delete folder.')
    }
}

const renameFolder = (folder) => {

    editingFolder.value = folder

    newFolderName.value = folder.name

    renameFolderModal.value = true

}

const saveFolderName = async () => {
    try {
        await axios.put(`/private-document-repository/folder/${editingFolder.value.id}`, {
            name: newFolderName.value
        }
        )
        message.success("Folder renamed.")
        renameFolderModal.value = false
        loadFolders()
    } catch {
        message.error("Unable to rename folder.")
    }
}

const renameFile = (file) => {
    editingFile.value = file
    newFileName.value = file.file_name
    renameFileModal.value = true

}

const saveFileName = async () => {
    try {
        await axios.put(`/private-document-repository/file/${editingFile.value.id}`,
            {
                file_name: newFileName.value
            }
        )
        message.success("File renamed successfully.")
        renameFileModal.value = false
        openFolder(selectedFolder.value)
    } catch {
        message.error("Unable to rename file.")
    }
}

const filteredFolders = computed(() => {
    return folders.value.filter(folder =>
        folder.name.toLowerCase().includes(search.value.toLowerCase())
    )
})

const fileIcon = (fileName) => {

    const ext = fileName.split('.').pop().toLowerCase()

    switch (ext) {

        case 'pdf':
            return '/assets/icons/pdf.png'

        case 'doc':
        case 'docx':
            return '/assets/icons/word.png'

        case 'xls':
        case 'xlsx':
        case 'csv':
            return '/assets/icons/excel.png'

        case 'ppt':
        case 'pptx':
            return '/assets/icons/powerpoint.png'

        case 'jpg':
        case 'jpeg':
        case 'png':
        case 'gif':
        case 'bmp':
        case 'webp':
            return '/assets/icons/image.png'

        case 'zip':
        case 'rar':
        case '7z':
            return '/assets/icons/zip.png'

        case 'txt':
            return '/assets/icons/text.png'

        default:
            return '/assets/icons/file.png'
    }

}

const formatFileSize = (bytes) => {

    if (!bytes) return '-'

    if (bytes < 1024)
        return bytes + ' B'

    if (bytes < 1024 * 1024)
        return (bytes / 1024).toFixed(2) + ' KB'

    if (bytes < 1024 * 1024 * 1024)
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB'

    return (bytes / (1024 * 1024 * 1024)).toFixed(2) + ' GB'

}

const formatDate = (date) => {

    return new Date(date).toLocaleString()

}

onMounted(() => {
    loadFolders()
})
</script>

<template>

    <Head title="Private Document Repository" />

    <AuthenticatedLayout>

        <div class="p-6">

            <!-- Header -->

            <!-- <div class="bg-white rounded-lg shadow p-6 mb-6">

                <div class="flex justify-between items-center">

                    <div>
                        <h2 class="text-2xl font-bold">
                            Confidential Internal Documents
                        </h2>

                        <p class="text-gray-500 mt-1">
                            Secure repository for internal documents.
                        </p>
                    </div>

                    <a-input-search v-model:value="search" placeholder="Search folders..." allow-clear class="mb-5" />

                    <a-button type="primary" @click="createFolderModal = true">

                        New Folder

                    </a-button>

                </div>

            </div> -->

<!-- Header -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">

        <!-- Left -->
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                Confidential Internal Documents
            </h2>

            <p class="text-gray-500 mt-1">
                Secure repository for storing and managing confidential internal documents.
            </p>
        </div>

        <!-- Right -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">

            <a-input-search
                v-model:value="search"
                placeholder="Search folders..."
                allow-clear
                class="w-full sm:w-80"
            />

            <a-button
                type="primary"
                size="large"
                @click="createFolderModal = true">

                <template #icon>
                    <PlusOutlined />
                </template>

                New Folder

            </a-button>

        </div>

    </div>

</div>
            <div v-if="uploadProgress > 0" class="mb-5">

                <a-progress :percent="uploadProgress" status="active" />

            </div>



            <!-- Folder View -->
            <div v-if="selectedFolder == null" class="bg-white rounded-lg shadow p-6">

                <div class="flex items-center gap-2 mb-6">
                    <img src="/assets/document.png" class="w-6 h-6" />
                    <h3 class="text-lg font-semibold">
                        Folders
                    </h3>
                </div>

                <div v-if="folders.length" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-6">

                    <div v-for="folder in filteredFolders" :key="folder.id"
                        class="relative cursor-pointer rounded-lg border hover:border-blue-500 hover:shadow-md p-4 transition text-center">

                        <!-- Rename Button -->
                        <a-tooltip title="Rename folder">
                            <a-button size="small" class="absolute top-2 left-2" @click.stop="renameFolder(folder)">
                                <EditOutlined />
                            </a-button>
                        </a-tooltip>

                        <!-- Delete Button -->
                        <a-tooltip title="Delete folder">
                            <a-popconfirm title="Delete folder?" @confirm.stop="deleteFolder(folder)">
                                <a-button danger size="small" class="absolute top-2 right-2" @click.stop>
                                    <DeleteOutlined />
                                </a-button>
                            </a-popconfirm>
                        </a-tooltip>


                        <!-- Folder -->
                        <div @dblclick="openFolder(folder)">
                            <img src="/assets/document.png" class="w-20 h-20 mx-auto" />

                            <p class="mt-3 font-medium">
                                {{ folder.name }}
                            </p>
                        </div>
                    </div>
                </div>
                <a-empty v-else description="No folders created" />
            </div>


            <!-- Folder Details -->

            <div v-else class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-center mb-6">
                    <div class="flex items-center gap-3">
                        <a-button @click="goBack">
                            ← Back
                        </a-button>

                        <div>
                            <h2 class="text-xl font-bold">
                                {{ selectedFolder.name }}
                            </h2>

                            <p class="text-gray-500">
                                Upload and manage files
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Upload -->

                <a-upload-dragger :showUploadList="false" :customRequest="uploadFile">
                    <p class="ant-upload-drag-icon">
                        📁
                    </p>

                    <p class="ant-upload-text">
                        Click or Drag Files Here
                    </p>

                    <p class="ant-upload-hint">
                        Drag documents into this folder to upload.
                    </p>

                </a-upload-dragger>

                <!-- Files -->
                <div class="mt-8">
                    <a-table :dataSource="files" :pagination="false" rowKey="id" :scroll="{ x: 1100 }">
                        <a-table-column title="File" :width="350">

                            <template #default="{ record }">

                                <div class="flex items-center gap-3">

                                    <img :src="fileIcon(record.file_name)" class="w-10 h-10 object-contain" />

                                    <div>
                                        <div class="font-medium truncate max-w-[220px]" :title="record.file_name">

                                            {{ record.file_name }}

                                        </div>

                                        <div class="text-xs text-gray-500">

                                            {{ record.file_type }}

                                        </div>

                                    </div>

                                </div>

                            </template>

                        </a-table-column>

                        <a-table-column title="Size" :width="120">
                            <template #default="{ record }">
                                {{ formatFileSize(record.file_size) }}
                            </template>
                        </a-table-column>

                        <a-table-column title="Uploaded" :width="180">
                            <template #default="{ record }">
                                {{ formatDate(record.created_at) }}
                            </template>
                        </a-table-column>

                        <a-table-column title="Actions" :width="340" fixed="right">
                            <template #default="{ record }">
                                <a-space wrap size="small">

                                    <a-tooltip title="Preview file">
                                        <a-button type="primary" ghost @click="preview(record)">
                                            <EyeOutlined />
                                        </a-button>
                                    </a-tooltip>

                                    <a-tooltip title="Download file">
                                        <a-button @click="download(record)">
                                            <DownloadOutlined />
                                        </a-button>
                                    </a-tooltip>

                                    <a-tooltip title="Rename file">
                                        <a-button @click="renameFile(record)">
                                            <EditOutlined />
                                        </a-button>
                                    </a-tooltip>

                                    <a-tooltip title="Delete file">
                                        <a-popconfirm title="Delete this file?" ok-text="Yes" cancel-text="No"
                                            @confirm="deleteFile(record)">
                                            <a-button danger>
                                                <DeleteOutlined />
                                            </a-button>
                                        </a-popconfirm>
                                    </a-tooltip>

                                </a-space>
                            </template>
                        </a-table-column>

                    </a-table>
                </div>
            </div>
        </div>

        <!-- Create Folder Modal -->
        <a-modal v-model:open="createFolderModal" title="Create Folder" @ok="createFolder">
            <a-input v-model:value="folderName" placeholder="Enter folder name" />
        </a-modal>

        <!-- Rename Folder -->
        <a-modal v-model:open="renameFolderModal" title="Rename Folder" @ok="saveFolderName">
            <a-input v-model:value="newFolderName" />
        </a-modal>

        <!-- Rename file -->
        <a-modal v-model:open="renameFileModal" title="Rename File" @ok="saveFileName">
            <a-input v-model:value="newFileName" />
        </a-modal>

    </AuthenticatedLayout>

</template>

<style scoped>
.ant-upload-drag {
    border-radius: 8px;
}
</style>