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

        <!-- ========================================================= -->
        <!-- PAGE HEADER -->
        <!-- ========================================================= -->

        <template #header>

            <div class="flex items-center gap-3">

                <div
                    class="w-10 h-10
                           rounded-xl
                           bg-teal-50
                           flex
                           items-center
                           justify-center"
                >

                    <VideoCameraOutlined
                        class="text-xl text-teal-600"
                    />

                </div>

                <div>

                    <h2
                        class="text-xl
                               font-semibold
                               text-gray-800"
                    >
                        Short Videos
                    </h2>

                    <p
                        class="text-xs
                               text-gray-500
                               mt-0.5"
                    >
                        Video content management
                    </p>

                </div>

            </div>

        </template>


        <!-- ========================================================= -->
        <!-- MAIN CONTENT -->
        <!-- ========================================================= -->

        <div
            class="p-4 sm:p-6
                   bg-gray-50
                   min-h-screen"
        >

            <!-- ===================================================== -->
            <!-- PAGE HEADER CARD -->
            <!-- ===================================================== -->

            <a-card
                :bordered="false"
                class="mb-6
                       rounded-2xl
                       shadow-sm"
            >

                <div
                    class="flex flex-col
                           xl:flex-row
                           xl:items-center
                           xl:justify-between
                           gap-6"
                >

                    <!-- Title -->

                    <div>

                        <div
                            class="flex
                                   items-center
                                   gap-3"
                        >

                            <div
                                class="w-12 h-12
                                       rounded-xl
                                       bg-teal-50
                                       flex
                                       items-center
                                       justify-center"
                            >

                                <VideoCameraOutlined
                                    class="text-2xl
                                           text-teal-600"
                                />

                            </div>

                            <div>

                                <h2
                                    class="text-2xl
                                           font-bold
                                           text-gray-800"
                                >
                                    Short Video Repository
                                </h2>

                                <p
                                    class="text-gray-500
                                           mt-1"
                                >
                                    Upload, manage and organize
                                    your video content.
                                </p>

                            </div>

                        </div>

                    </div>


                    <!-- Controls -->

                    <div
                        class="flex
                               flex-col
                               sm:flex-row
                               gap-3"
                    >

                        <a-input-search
                            v-model:value="search"
                            allow-clear
                            placeholder="Search videos..."
                            size="large"
                            class="w-full sm:w-80"
                        />

                        <a-upload
                            :beforeUpload="beforeUpload"
                            :showUploadList="false"
                            accept="video/*"
                        >

                            <a-button
                                type="primary"
                                size="large"
                                class="shadow-sm"
                            >

                                <template #icon>

                                    <PlusOutlined />

                                </template>

                                Upload Video

                            </a-button>

                        </a-upload>

                    </div>

                </div>

            </a-card>


            <!-- ===================================================== -->
            <!-- VIDEO GALLERY CARD -->
            <!-- ===================================================== -->

            <a-card
                :bordered="false"
                class="video-gallery-card
                       rounded-2xl
                       shadow-sm"
            >

                <!-- ================================================= -->
                <!-- GALLERY HEADER -->
                <!-- ================================================= -->

                <div
                    class="flex
                           flex-col
                           lg:flex-row
                           lg:items-center
                           lg:justify-between
                           gap-4
                           mb-6"
                >

                    <div>

                        <div
                            class="flex
                                   items-center
                                   gap-3"
                        >

                            <div
                                class="flex
                                       items-center
                                       justify-center
                                       w-11 h-11
                                       rounded-xl
                                       bg-teal-50"
                            >

                                <VideoCameraOutlined
                                    class="text-xl
                                           text-teal-600"
                                />

                            </div>

                            <div>

                                <h3
                                    class="text-xl
                                           font-bold
                                           text-gray-800"
                                >
                                    Video Gallery
                                </h3>

                                <p
                                    class="text-sm
                                           text-gray-500
                                           mt-0.5"
                                >
                                    Browse and manage your
                                    uploaded videos
                                </p>

                            </div>

                        </div>

                    </div>


                    <!-- Video Count -->

                    <div
                        class="flex
                               items-center
                               gap-2
                               px-4 py-2
                               rounded-full
                               bg-gray-50
                               border
                               border-gray-200"
                    >

                        <VideoCameraOutlined
                            class="text-teal-600"
                        />

                        <span
                            class="text-sm
                                   font-medium
                                   text-gray-600"
                        >

                            {{ filteredVideos.length }}

                            {{
                                filteredVideos.length === 1
                                    ? 'Video'
                                    : 'Videos'
                            }}

                        </span>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- LOADING -->
                <!-- ================================================= -->

                <div
                    v-if="loading"
                    class="grid
                           grid-cols-1
                           sm:grid-cols-2
                           lg:grid-cols-3
                           xl:grid-cols-4
                           gap-6"
                >

                    <div
                        v-for="i in 8"
                        :key="i"
                        class="overflow-hidden
                               rounded-2xl
                               border
                               border-gray-200
                               bg-white"
                    >

                        <!-- Thumbnail Skeleton -->

                        <div
                            class="aspect-video
                                   bg-gray-200
                                   animate-pulse"
                        ></div>

                        <!-- Content Skeleton -->

                        <div
                            class="p-5
                                   space-y-3"
                        >

                            <div
                                class="h-5
                                       w-4/5
                                       bg-gray-200
                                       rounded
                                       animate-pulse"
                            ></div>

                            <div
                                class="h-4
                                       w-full
                                       bg-gray-200
                                       rounded
                                       animate-pulse"
                            ></div>

                            <div
                                class="h-4
                                       w-2/3
                                       bg-gray-200
                                       rounded
                                       animate-pulse"
                            ></div>

                            <div
                                class="pt-3
                                       flex
                                       gap-2"
                            >

                                <div
                                    class="h-9
                                           flex-1
                                           bg-gray-200
                                           rounded-lg
                                           animate-pulse"
                                ></div>

                                <div
                                    class="h-9
                                           w-9
                                           bg-gray-200
                                           rounded-full
                                           animate-pulse"
                                ></div>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- VIDEO GALLERY -->
                <!-- ================================================= -->

                <div
                    v-else-if="filteredVideos.length"
                    class="grid
                           grid-cols-1
                           sm:grid-cols-2
                           lg:grid-cols-3
                           xl:grid-cols-4
                           gap-6"
                >

                    <div
                        v-for="video in filteredVideos"
                        :key="video.id"
                        class="group
                               overflow-hidden
                               rounded-2xl
                               border
                               border-gray-200
                               bg-white
                               hover:border-teal-200
                               hover:shadow-xl
                               transition-all
                               duration-300"
                    >

                        <!-- ========================================= -->
                        <!-- VIDEO PREVIEW -->
                        <!-- ========================================= -->

                        <div
                            class="relative
                                   aspect-video
                                   bg-gray-950
                                   overflow-hidden
                                   cursor-pointer"
                            @click="playVideo(video)"
                        >

                            <video
                                :src="`/storage/${video.video_path}`"
                                preload="metadata"
                                muted
                                playsinline
                                class="absolute
                                       inset-0
                                       w-full
                                       h-full
                                       object-cover
                                       transition-transform
                                       duration-500
                                       group-hover:scale-105"
                            ></video>


                            <!-- Dark Overlay -->

                            <div
                                class="absolute
                                       inset-0
                                       bg-gradient-to-t
                                       from-black/75
                                       via-black/10
                                       to-black/10
                                       opacity-80"
                            ></div>


                            <!-- Hover Overlay -->

                            <div
                                class="absolute
                                       inset-0
                                       flex
                                       items-center
                                       justify-center
                                       bg-black/20
                                       opacity-0
                                       group-hover:opacity-100
                                       transition-all
                                       duration-300"
                            >

                                <div
                                    class="w-16 h-16
                                           rounded-full
                                           bg-white/95
                                           shadow-2xl
                                           flex
                                           items-center
                                           justify-center
                                           transform
                                           scale-75
                                           group-hover:scale-100
                                           transition-transform
                                           duration-300"
                                >

                                    <EyeOutlined
                                        class="text-2xl
                                               text-teal-600"
                                    />

                                </div>

                            </div>


                            <!-- Video Badge -->

                            <div
                                class="absolute
                                       top-3
                                       left-3
                                       px-2.5
                                       py-1
                                       rounded-lg
                                       bg-teal-600/90
                                       backdrop-blur-sm
                                       text-white
                                       text-xs
                                       font-medium"
                            >

                                VIDEO

                            </div>


                            <!-- Duration -->

                            <div
                                class="absolute
                                       bottom-3
                                       right-3
                                       px-2.5
                                       py-1
                                       rounded-lg
                                       bg-black/75
                                       backdrop-blur-sm
                                       text-white
                                       text-xs
                                       font-semibold"
                            >

                                {{ formatDuration(video.duration) }}

                            </div>

                        </div>


                        <!-- ========================================= -->
                        <!-- VIDEO INFORMATION -->
                        <!-- ========================================= -->

                        <div class="p-5">

                            <!-- Title -->

                            <h4
                                class="text-base
                                       font-bold
                                       text-gray-800
                                       truncate
                                       group-hover:text-teal-600
                                       transition-colors"
                                :title="video.title"
                            >

                                {{ video.title }}

                            </h4>


                            <!-- Description -->

                            <p
                                v-if="video.description"
                                class="mt-2
                                       text-sm
                                       text-gray-500
                                       line-clamp-2
                                       leading-relaxed"
                            >

                                {{ video.description }}

                            </p>

                            <p
                                v-else
                                class="mt-2
                                       text-sm
                                       text-gray-400
                                       italic"
                            >

                                No description provided.

                            </p>


                            <!-- Metadata -->

                            <div
                                class="mt-4
                                       pt-4
                                       border-t
                                       border-gray-100
                                       grid
                                       grid-cols-2
                                       gap-3"
                            >

                                <!-- Date -->

                                <div>

                                    <p
                                        class="text-[11px]
                                               uppercase
                                               tracking-wide
                                               font-semibold
                                               text-gray-400"
                                    >

                                        Uploaded

                                    </p>

                                    <p
                                        class="text-xs
                                               text-gray-600
                                               mt-1
                                               truncate"
                                        :title="
                                            formatDate(
                                                video.created_at
                                            )
                                        "
                                    >

                                        {{ formatDate(video.created_at) }}

                                    </p>

                                </div>


                                <!-- Size -->

                                <div>

                                    <p
                                        class="text-[11px]
                                               uppercase
                                               tracking-wide
                                               font-semibold
                                               text-gray-400"
                                    >

                                        File Size

                                    </p>

                                    <p
                                        class="text-xs
                                               text-gray-600
                                               mt-1"
                                    >

                                        {{ formatSize(video.size) }}

                                    </p>

                                </div>

                            </div>


                            <!-- ===================================== -->
                            <!-- ACTIONS -->
                            <!-- ===================================== -->

                            <div
                                class="mt-5
                                       flex
                                       items-center
                                       justify-between
                                       gap-2"
                            >

                                <!-- Watch -->

                                <a-tooltip title="Watch Video">

                                    <a-button
                                        type="primary"
                                        class="flex-1"
                                        @click="playVideo(video)"
                                    >

                                        <template #icon>

                                            <EyeOutlined />

                                        </template>

                                        Watch

                                    </a-button>

                                </a-tooltip>


                                <!-- Download -->

                                <a-tooltip
                                    title="Download Video"
                                >

                                    <a-button
                                        shape="circle"
                                        @click="
                                            downloadVideo(video)
                                        "
                                    >

                                        <DownloadOutlined />

                                    </a-button>

                                </a-tooltip>


                                <!-- Rename -->

                                <a-tooltip
                                    title="Rename Video"
                                >

                                    <a-button
                                        shape="circle"
                                        @click="
                                            renameVideo(video)
                                        "
                                    >

                                        <EditOutlined />

                                    </a-button>

                                </a-tooltip>


                                <!-- Delete -->

                                <a-tooltip
                                    title="Delete Video"
                                >

                                    <a-button
                                        danger
                                        shape="circle"
                                        @click="
                                            deleteVideo(video)
                                        "
                                    >

                                        <DeleteOutlined />

                                    </a-button>

                                </a-tooltip>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- EMPTY STATE -->
                <!-- ================================================= -->

                <div
                    v-else
                    class="py-20
                           text-center"
                >

                    <div
                        class="mx-auto
                               w-20 h-20
                               rounded-2xl
                               bg-gray-50
                               border
                               border-gray-100
                               flex
                               items-center
                               justify-center"
                    >

                        <VideoCameraOutlined
                            class="text-3xl
                                   text-gray-300"
                        />

                    </div>

                    <h3
                        class="mt-5
                               text-lg
                               font-semibold
                               text-gray-700"
                    >

                        {{
                            search
                                ? 'No videos found'
                                : 'No videos uploaded yet'
                        }}

                    </h3>

                    <p
                        class="mt-2
                               text-sm
                               text-gray-400"
                    >

                        {{
                            search
                                ? 'Try searching with a different keyword.'
                                : 'Upload your first video to get started.'
                        }}

                    </p>

                    <a-button
                        v-if="search"
                        class="mt-5"
                        @click="search = ''"
                    >

                        Clear Search

                    </a-button>

                </div>

            </a-card>

        </div>


        <!-- ========================================================= -->
        <!-- UPLOAD MODAL -->
        <!-- ========================================================= -->

        <a-modal
            v-model:open="uploadModal"
            width="900px"
            title="Upload Video"
            :footer="null"
            destroyOnClose
        >

            <div
                class="grid
                       lg:grid-cols-2
                       gap-8"
            >

                <!-- Preview -->

                <div>

                    <div
                        class="rounded-xl
                               overflow-hidden
                               bg-black
                               shadow-lg"
                    >

                        <video
                            v-if="previewVideo"
                            controls
                            playsinline
                            class="w-full
                                   max-h-[450px]
                                   bg-black"
                        >

                            <source
                                :src="previewVideo"
                                :type="videoType"
                            />

                        </video>

                    </div>

                    <div
                        class="mt-4
                               p-4
                               rounded-xl
                               bg-gray-50
                               border
                               border-gray-100"
                    >

                        <div
                            class="grid
                                   grid-cols-3
                                   gap-3
                                   text-center"
                        >

                            <div>

                                <p
                                    class="text-xs
                                           text-gray-400"
                                >
                                    Duration
                                </p>

                                <p
                                    class="font-semibold
                                           text-gray-700
                                           mt-1"
                                >

                                    {{ formatDuration(duration) }}

                                </p>

                            </div>

                            <div>

                                <p
                                    class="text-xs
                                           text-gray-400"
                                >
                                    Size
                                </p>

                                <p
                                    class="font-semibold
                                           text-gray-700
                                           mt-1"
                                >

                                    {{ formatSize(videoSize) }}

                                </p>

                            </div>

                            <div>

                                <p
                                    class="text-xs
                                           text-gray-400"
                                >
                                    Format
                                </p>

                                <p
                                    class="font-semibold
                                           text-gray-700
                                           mt-1"
                                >

                                    {{ videoType || 'Video' }}

                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- Details -->

                <div>

                    <a-form layout="vertical">

                        <a-form-item
                            label="Video Title"
                            required
                        >

                            <a-input
                                v-model:value="videoTitle"
                                size="large"
                                placeholder="Enter video title"
                            />

                        </a-form-item>


                        <a-form-item
                            label="Description"
                        >

                            <a-textarea
                                v-model:value="videoDescription"
                                :rows="5"
                                placeholder="Describe this video..."
                            />

                        </a-form-item>

                    </a-form>


                    <!-- Upload Progress -->

                    <div
                        v-if="uploadProgress > 0"
                        class="mt-5"
                    >

                        <div
                            class="flex
                                   justify-between
                                   text-sm
                                   mb-2"
                        >

                            <span
                                class="text-gray-500"
                            >
                                Uploading...
                            </span>

                            <span
                                class="font-semibold
                                       text-teal-600"
                            >

                                {{ uploadProgress }}%

                            </span>

                        </div>

                        <a-progress
                            :percent="uploadProgress"
                            status="active"
                            :showInfo="false"
                        />

                    </div>


                    <!-- Actions -->

                    <div
                        class="flex
                               justify-end
                               gap-3
                               mt-8"
                    >

                        <a-button
                            size="large"
                            @click="closeUpload"
                        >

                            Cancel

                        </a-button>

                        <a-button
                            type="primary"
                            size="large"
                            :loading="loading"
                            @click="uploadVideo"
                        >

                            <template #icon>

                                <PlusOutlined />

                            </template>

                            Upload Video

                        </a-button>

                    </div>

                </div>

            </div>

        </a-modal>


        <!-- ========================================================= -->
        <!-- VIDEO PLAYER MODAL -->
        <!-- ========================================================= -->

        <a-modal
            v-model:open="playerModal"
            :footer="null"
            width="1000px"
            centered
            destroyOnClose
        >

            <div
                v-if="selectedVideo"
                class="overflow-hidden
                       rounded-xl
                       bg-black"
            >

                <!-- Player -->

                <video
                    controls
                    autoplay
                    playsinline
                    class="w-full
                           max-h-[70vh]
                           bg-black"
                >

                    <source
                        :src="
                            `/storage/${selectedVideo.video_path}`
                        "
                        :type="
                            selectedVideo.mime_type ||
                            'video/mp4'
                        "
                    />

                    Your browser does not support
                    video playback.

                </video>


                <!-- Video Information -->

                <div
                    class="bg-white
                           p-5
                           sm:p-6"
                >

                    <div
                        class="flex
                               flex-col
                               sm:flex-row
                               sm:items-start
                               sm:justify-between
                               gap-4"
                    >

                        <div>

                            <h2
                                class="text-xl
                                       sm:text-2xl
                                       font-bold
                                       text-gray-800"
                            >

                                {{ selectedVideo.title }}

                            </h2>

                            <div
                                class="mt-2
                                       flex
                                       flex-wrap
                                       gap-4
                                       text-sm
                                       text-gray-500"
                            >

                                <span>

                                    {{ formatDate(
                                        selectedVideo.created_at
                                    ) }}

                                </span>

                                <span>

                                    {{ formatSize(
                                        selectedVideo.size
                                    ) }}

                                </span>

                                <span>

                                    {{ formatDuration(
                                        selectedVideo.duration
                                    ) }}

                                </span>

                            </div>

                        </div>

                    </div>


                    <p
                        v-if="selectedVideo.description"
                        class="mt-4
                               text-gray-600
                               leading-relaxed"
                    >

                        {{ selectedVideo.description }}

                    </p>

                </div>

            </div>

        </a-modal>


        <!-- ========================================================= -->
        <!-- RENAME MODAL -->
        <!-- ========================================================= -->

        <a-modal
            v-model:open="renameModal"
            title="Rename Video"
            okText="Save Changes"
            cancelText="Cancel"
            :confirmLoading="loading"
            @ok="saveVideoName"
        >

            <div class="py-3">

                <p
                    class="text-sm
                           text-gray-500
                           mb-3"
                >

                    Enter a new name for this video.

                </p>

                <a-input
                    v-model:value="newVideoTitle"
                    size="large"
                    placeholder="Video title"
                    @keyup.enter="saveVideoName"
                />

            </div>

        </a-modal>

    </AuthenticatedLayout>

</template>


