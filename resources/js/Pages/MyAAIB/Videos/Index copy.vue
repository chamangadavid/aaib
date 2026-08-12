<!-- resources\js\Pages\MyAAIB\Videos\Index.vue -->
<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import axios from 'axios'

import {
    message,
    Modal
} from 'ant-design-vue'

import {
    PlusOutlined,
    DeleteOutlined,
    DownloadOutlined,
    EyeOutlined,
    EditOutlined,
    VideoCameraOutlined
} from '@ant-design/icons-vue'

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const loading = ref(false)

const videos = ref([])

const selectedVideo = ref(null)

const uploadModal = ref(false)

const playerModal = ref(false)

const renameModal = ref(false)

const uploadProgress = ref(0)

const search = ref('')

const editingVideo = ref(null)

const newVideoTitle = ref('')

const previewVideo = ref('')

const selectedFile = ref(null)

const videoTitle = ref('')

const videoDescription = ref('')

const duration = ref(0)

const videoSize = ref(0)

const videoType = ref('')

const thumbnail = ref(null)


/*
|--------------------------------------------------------------------------
| Computed
|--------------------------------------------------------------------------
*/

const filteredVideos = computed(() => {

    return videos.value.filter(video =>

        video.title
            .toLowerCase()
            .includes(search.value.toLowerCase())

    )

})


const generateThumbnail = (file) => {

    return new Promise((resolve) => {

        const video = document.createElement('video')

        video.preload = 'metadata'

        video.src = URL.createObjectURL(file)

        video.muted = true

        video.playsInline = true

        video.currentTime = 1

        video.onloadeddata = () => {

            const canvas = document.createElement('canvas')

            canvas.width = video.videoWidth

            canvas.height = video.videoHeight

            const ctx = canvas.getContext('2d')

            ctx.drawImage(
                video,
                0,
                0,
                canvas.width,
                canvas.height
            )

            canvas.toBlob(blob => {

                thumbnail.value = new File(

                    [blob],

                    'thumbnail.jpg',

                    {

                        type: 'image/jpeg'

                    }

                )

                resolve()

            }, 'image/jpeg', 0.9)

        }

    })

}

/*
|--------------------------------------------------------------------------
| Load Videos
|--------------------------------------------------------------------------
*/

const loadVideos = async () => {

    loading.value = true

    try {

        const response = await axios.get(
            '/videos-all'
        )

        videos.value = response.data

    } catch {

        message.error('Unable to load videos.')

    } finally {

        loading.value = false

    }

}

/*
|--------------------------------------------------------------------------
| Select Video
|--------------------------------------------------------------------------
*/

const beforeUpload = (file) => {

    selectedFile.value = file

    previewVideo.value = URL.createObjectURL(file)

    generateThumbnail(file)
    
    videoTitle.value = file.name

    videoSize.value = file.size

    videoType.value = file.type

    const video = document.createElement('video')

    video.preload = 'metadata'

    video.onloadedmetadata = () => {

        duration.value = Math.round(video.duration / 2)

    }

    video.src = previewVideo.value

    uploadModal.value = true

    return false

}

/*
|--------------------------------------------------------------------------
| Upload
|--------------------------------------------------------------------------
*/

const uploadVideo = async () => {

    if (!selectedFile.value) {

        message.warning('Please choose a video.')

        return

    }

    const formData = new FormData()

    formData.append(
        'title',
        videoTitle.value
    )

    formData.append(
        'description',
        videoDescription.value
    )

    formData.append(
        'thumbnail',
        thumbnail.value
    )

    formData.append(
        'video',
        selectedFile.value
    )

    loading.value = true

    try {

        await axios.post(

            '/videos/upload',

            formData,

            {

                headers: {

                    'Content-Type':'multipart/form-data'

                },

                onUploadProgress(progressEvent){

                    uploadProgress.value = Math.round(

                        progressEvent.loaded * 100 /

                        progressEvent.total

                    )

                }

            }

        )

        uploadProgress.value = 100

        message.success('Video uploaded successfully.')

        closeUpload()

        loadVideos()

    } catch {

        message.error('Upload failed.')

    } finally {

        loading.value = false

        setTimeout(()=>{

            uploadProgress.value=0

        },1000)

    }

}

/*
|--------------------------------------------------------------------------
| Close Upload
|--------------------------------------------------------------------------
*/

const closeUpload = () => {

    uploadModal.value=false

    selectedFile.value=null

    previewVideo.value=''

    duration.value=0

    videoTitle.value=''

    videoDescription.value=''

    videoSize.value=0

    videoType.value=''

}

/*
|--------------------------------------------------------------------------
| Preview
|--------------------------------------------------------------------------
*/

const playVideo=(video)=>{

    selectedVideo.value=video

    playerModal.value=true

}

/*
|--------------------------------------------------------------------------
| Download
|--------------------------------------------------------------------------
*/

const downloadVideo=(video)=>{

    window.open(

        `/videos/download/${video.id}`

    )

}

/*
|--------------------------------------------------------------------------
| Delete
|--------------------------------------------------------------------------
*/

const deleteVideo=(video)=>{

    Modal.confirm({

        title:'Delete Video',

        content:'Are you sure you want to delete this video?',

        okText:'Delete',

        cancelText:'Cancel',

        okButtonProps:{

            danger:true

        },

        async onOk(){

            try{

                await axios.delete(

                    `/videos/${video.id}`

                )

                message.success('Video deleted.')

                loadVideos()

            }catch{

                message.error('Unable to delete video.')

            }

        }

    })

}

/*
|--------------------------------------------------------------------------
| Rename
|--------------------------------------------------------------------------
*/

const renameVideo=(video)=>{

    editingVideo.value=video

    newVideoTitle.value=video.title

    renameModal.value=true

}

const saveVideoName=async()=>{

    try{

        await axios.put(

            `/videos/${editingVideo.value.id}`,

            {

                title:newVideoTitle.value

            }

        )

        message.success('Video renamed.')

        renameModal.value=false

        loadVideos()

    }catch{

        message.error('Unable to rename.')

    }

}

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

const formatSize=(bytes)=>{

    if(bytes<1024)

        return bytes+' B'

    if(bytes<1024*1024)

        return (bytes/1024).toFixed(2)+' KB'

    if(bytes<1024*1024*1024)

        return (bytes/1024/1024).toFixed(2)+' MB'

    return (bytes/1024/1024/1024).toFixed(2)+' GB'

}

const formatDuration=(seconds)=>{

    const mins=Math.floor(seconds/60)

    const secs=seconds%60

    return `${mins}:${secs.toString().padStart(2,'0')}`

}

const formatDate=(date)=>{

    return new Date(date).toLocaleString()

}

/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/

onMounted(()=>{

    loadVideos()

})
</script>
<template>

    <Head title="Videos" />

    <AuthenticatedLayout>

        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Short Videos
            </h2>
        </template>

        <div class="p-6">

            <!-- Header -->

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">

                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-5">

                    <div>

                        <h2 class="text-2xl font-bold text-gray-800">
                            Short Video Repository
                        </h2>

                        <p class="text-gray-500 mt-1">
                            Upload, manage and share short internal videos.
                        </p>

                    </div>

                    <div class="flex flex-col sm:flex-row gap-3">

                        <a-input-search
                            v-model:value="search"
                            allow-clear
                            placeholder="Search videos..."
                            class="w-full sm:w-80"
                        />

                        <a-upload
                            :beforeUpload="beforeUpload"
                            :showUploadList="false"
                            accept="video/*">

                            <a-button
                                type="primary"
                                size="large">

                                <template #icon>

                                    <PlusOutlined />

                                </template>

                                Upload Video

                            </a-button>

                        </a-upload>

                    </div>

                </div>

            </div>

            <!-- Gallery -->

            <div
                v-if="filteredVideos.length"
                class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">

                <a-card
                    v-for="video in filteredVideos"
                    :key="video.id"
                    hoverable
                    class="overflow-hidden rounded-xl">

                    <template #cover>

                        <div
                            class="relative group cursor-pointer"
                            @click="playVideo(video)">

                            <video
                                :src="`/storage/${video.video_path}`"
                                class="h-56 w-full object-cover"
                            />

                            <div
                                class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">

                                <VideoCameraOutlined
                                    class="text-white text-5xl" />

                            </div>

                            <div
                                class="absolute bottom-2 right-2 bg-black/70 text-white px-2 py-1 rounded text-xs">

                                {{ formatDuration(video.duration) }}

                            </div>

                        </div>

                    </template>

                    <div>

                        <h3
                            class="font-semibold truncate">

                            {{ video.title }}

                        </h3>

                        <p class="text-xs text-gray-500 mt-1">

                            {{ formatDate(video.created_at) }}

                        </p>

                        <p class="text-xs text-gray-500">

                            {{ formatSize(video.size) }}

                        </p>

                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">

                        <a-tooltip title="Preview">

                            <a-button
                                shape="circle"
                                @click="playVideo(video)">

                                <EyeOutlined />

                            </a-button>

                        </a-tooltip>

                        <a-tooltip title="Download">

                            <a-button
                                shape="circle"
                                @click="downloadVideo(video)">

                                <DownloadOutlined />

                            </a-button>

                        </a-tooltip>

                        <a-tooltip title="Rename">

                            <a-button
                                shape="circle"
                                @click="renameVideo(video)">

                                <EditOutlined />

                            </a-button>

                        </a-tooltip>

                        <a-tooltip title="Delete">

                            <a-button
                                danger
                                shape="circle"
                                @click="deleteVideo(video)">

                                <DeleteOutlined />

                            </a-button>

                        </a-tooltip>

                    </div>

                </a-card>

            </div>

            <a-empty
                v-else
                description="No videos uploaded yet." />

        </div>

        <!-- Upload Modal -->

        <a-modal
            v-model:open="uploadModal"
            width="900px"
            title="Upload Video"
            :footer="null">

            <div
                class="grid lg:grid-cols-2 gap-8">

                <!-- Preview -->

                <div>

                    <video

                        v-if="previewVideo"

                        controls

                        class="w-full rounded-lg shadow">

                        <source
                            :src="previewVideo" />

                    </video>

                </div>

                <!-- Details -->

                <div>

                    <a-form layout="vertical">

                        <a-form-item
                            label="Video Title">

                            <a-input
                                v-model:value="videoTitle" />

                        </a-form-item>

                        <a-form-item
                            label="Description">

                            <a-textarea
                                :rows="4"
                                v-model:value="videoDescription" />

                        </a-form-item>

                    </a-form>

                    <div class="space-y-2 text-gray-600">

                        <div>

                            Duration :
                            <strong>

                                {{ formatDuration(duration) }}

                            </strong>

                        </div>

                        <div>

                            Size :
                            <strong>

                                {{ formatSize(videoSize) }}

                            </strong>

                        </div>

                        <div>

                            Type :
                            <strong>

                                {{ videoType }}

                            </strong>

                        </div>

                    </div>

                    <a-progress
                        v-if="uploadProgress>0"
                        class="mt-5"
                        :percent="uploadProgress"
                        status="active" />

                    <div
                        class="flex justify-end gap-3 mt-6">

                        <a-button
                            @click="closeUpload">

                            Cancel

                        </a-button>

                        <a-button
                            type="primary"
                            :loading="loading"
                            @click="uploadVideo">

                            Upload

                        </a-button>

                    </div>

                </div>

            </div>

        </a-modal>

        <!-- Video Player -->

        <a-modal
            v-model:open="playerModal"
            :footer="null"
            width="900px">

            <video

                v-if="selectedVideo"

                controls

                autoplay

                class="w-full rounded">

                <source
                    :src="`/storage/${selectedVideo.video_path}`" />

            </video>

        </a-modal>

        <!-- Rename -->

        <a-modal
            v-model:open="renameModal" 
            title="Rename Video"
            @ok="saveVideoName">

            <a-input
                v-model:value="newVideoTitle" />

        </a-modal>

    </AuthenticatedLayout>

</template>