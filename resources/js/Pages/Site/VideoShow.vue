<!-- resources\js\Pages\Site\VideoShow.vue -->
<script setup>
import PageLayout from '@/Components/PageLayout.vue'
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import {
    PlayCircleOutlined,
    VideoCameraOutlined,
    SearchOutlined,
    CloseOutlined,
    CalendarOutlined,
    ClockCircleOutlined,
} from '@ant-design/icons-vue'
import { message } from 'ant-design-vue'

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
})

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const videos = ref([])
const loading = ref(false)
const search = ref('')
const selectedVideo = ref(null)
const playerOpen = ref(false)

/*
|--------------------------------------------------------------------------
| Fetch public videos
|--------------------------------------------------------------------------
*/

const loadVideos = async () => {
    loading.value = true

    try {
        const response = await axios.get('/get-public-videos')

        videos.value = response.data.videos || []

    } catch (error) {
        console.error(error)

        message.error(
            'Unable to load videos. Please try again later.'
        )
    } finally {
        loading.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/

const filteredVideos = computed(() => {
    const term = search.value.trim().toLowerCase()

    if (!term) {
        return videos.value
    }

    return videos.value.filter(video => {
        return (
            video.title?.toLowerCase().includes(term) ||
            video.description?.toLowerCase().includes(term)
        )
    })
})

/*
|--------------------------------------------------------------------------
| Featured video
|--------------------------------------------------------------------------
*/

const featuredVideo = computed(() => {
    return videos.value.length
        ? videos.value[0]
        : null
})

/*
|--------------------------------------------------------------------------
| Open player
|--------------------------------------------------------------------------
*/

const playVideo = (video) => {
    selectedVideo.value = video
    playerOpen.value = true
}

/*
|--------------------------------------------------------------------------
| Close player
|--------------------------------------------------------------------------
*/

const closePlayer = () => {
    playerOpen.value = false
    selectedVideo.value = null
}

/*
|--------------------------------------------------------------------------
| Format duration
|--------------------------------------------------------------------------
*/

const formatDuration = (seconds) => {
    if (!seconds || seconds <= 0) {
        return 'Video'
    }

    const mins = Math.floor(seconds / 60)
    const secs = Math.floor(seconds % 60)

    return `${mins}:${secs.toString().padStart(2, '0')}`
}

/*
|--------------------------------------------------------------------------
| Format date
|--------------------------------------------------------------------------
*/

const formatDate = (date) => {
    if (!date) {
        return ''
    }

    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    })
}

/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/

onMounted(() => {
    loadVideos()
})
</script>

<template>
    <PageLayout
        title="Videos"
        :canLogin="canLogin"
        :canRegister="canRegister"
        :showHero="true"
    >

        <!-- ========================================================= -->
        <!-- HERO -->
        <!-- ========================================================= -->

        <template #hero>

            <div class="text-center mt-12 px-4">

                <div
                    class="inline-flex items-center justify-center
                           w-20 h-20 rounded-3xl
                           bg-white/10 backdrop-blur-md
                           border border-white/10
                           shadow-2xl mb-7"
                >
                    <VideoCameraOutlined
                        class="text-4xl text-teal-400"
                    />
                </div>

                <h1
                    class="text-4xl sm:text-5xl lg:text-6xl
                           font-bold leading-tight mb-6"
                >
                    <span
                        class="bg-gradient-to-r
                               from-teal-400
                               via-emerald-400
                               to-teal-300
                               bg-clip-text
                               text-transparent"
                    >
                        Video Showcasing
                    </span>
                </h1>

                <p
                    class="text-lg sm:text-xl
                           text-white/80
                           max-w-3xl mx-auto
                           leading-relaxed"
                >
                    <strong>Experience our story in motion.</strong> 
                    Discover the milestones, innovations, community impact, 
                    and key moments that define who we are.
                </p>

                <!-- Video count -->

                <div
                    class="mt-8 inline-flex items-center gap-3
                           px-5 py-2.5 rounded-full
                           bg-white/10
                           border border-white/10
                           backdrop-blur-md
                           text-white/90"
                >
                    <VideoCameraOutlined
                        class="text-teal-400"
                    />

                    <span>
                        {{ videos.length }}
                        {{ videos.length === 1 ? 'Video' : 'Videos' }}
                    </span>
                </div>

            </div>

        </template>


        <!-- ========================================================= -->
        <!-- MAIN CONTENT -->
        <!-- ========================================================= -->

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">

            <!-- ===================================================== -->
            <!-- FEATURED VIDEO -->
            <!-- ===================================================== -->

            <div
                v-if="featuredVideo && !search"
                class="mb-14"
            >

                <div class="flex items-center justify-between mb-5">

                    <div>
                        <p
                            class="text-sm font-semibold
                                   uppercase tracking-widest
                                   text-teal-600"
                        >
                            Featured
                        </p>

                        <h2
                            class="text-2xl sm:text-3xl
                                   font-bold text-gray-900"
                        >
                            Latest Video
                        </h2>
                    </div>

                </div>

                <div
                    class="group relative overflow-hidden
                           rounded-3xl
                           bg-gray-950
                           shadow-2xl
                           cursor-pointer"
                    @click="playVideo(featuredVideo)"
                >

                    <!-- Thumbnail -->

                    <div class="relative aspect-video">

                        <img
                            v-if="featuredVideo.thumbnail_url"
                            :src="featuredVideo.thumbnail_url"
                            :alt="featuredVideo.title"
                            class="absolute inset-0
                                   w-full h-full
                                   object-cover
                                   transition duration-700
                                   group-hover:scale-105"
                        />

                        <video
                            v-else
                            :src="featuredVideo.video_url"
                            muted
                            preload="metadata"
                            class="absolute inset-0
                                   w-full h-full
                                   object-cover"
                        />

                        <!-- Dark overlay -->

                        <div
                            class="absolute inset-0
                                   bg-gradient-to-t
                                   from-black/90
                                   via-black/20
                                   to-black/10"
                        ></div>

                        <!-- Play -->

                        <div
                            class="absolute inset-0
                                   flex items-center
                                   justify-center"
                        >

                            <div
                                class="w-20 h-20
                                       rounded-full
                                       bg-white/95
                                       flex items-center
                                       justify-center
                                       shadow-2xl
                                       transition duration-300
                                       group-hover:scale-110"
                            >
                                <PlayCircleOutlined
                                    class="text-5xl text-teal-600"
                                />
                            </div>

                        </div>

                        <!-- Featured information -->

                        <div
                            class="absolute
                                   bottom-0 left-0 right-0
                                   p-6 sm:p-8
                                   text-white"
                        >

                            <div
                                class="flex items-center gap-2
                                       text-sm text-white/70
                                       mb-3"
                            >
                                <CalendarOutlined />

                                {{ formatDate(featuredVideo.created_at) }}
                            </div>

                            <h3
                                class="text-2xl sm:text-3xl
                                       font-bold
                                       max-w-3xl"
                            >
                                {{ featuredVideo.title }}
                            </h3>

                            <p
                                v-if="featuredVideo.description"
                                class="mt-2
                                       text-white/75
                                       max-w-2xl
                                       line-clamp-2"
                            >
                                {{ featuredVideo.description }}
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            <!-- ===================================================== -->
            <!-- SEARCH -->
            <!-- ===================================================== -->

            <div
                class="flex flex-col
                       md:flex-row
                       md:items-end
                       md:justify-between
                       gap-5 mb-8"
            >

                <div>

                    <p
                        class="text-sm font-semibold
                               uppercase tracking-widest
                               text-teal-600"
                    >
                        Our Videos
                    </p>

                    <h2
                        class="text-2xl sm:text-3xl
                               font-bold text-gray-900"
                    >
                        Explore Our Collection
                    </h2>

                </div>

                <div class="w-full md:w-96">

                    <a-input
                        v-model:value="search"
                        size="large"
                        allow-clear
                        placeholder="Search videos..."
                    >
                        <template #prefix>
                            <SearchOutlined
                                class="text-gray-400"
                            />
                        </template>
                    </a-input>

                </div>

            </div>


            <!-- ===================================================== -->
            <!-- LOADING -->
            <!-- ===================================================== -->

            <div
                v-if="loading"
                class="grid grid-cols-1
                       sm:grid-cols-2
                       lg:grid-cols-3
                       gap-7"
            >

                <div
                    v-for="i in 6"
                    :key="i"
                    class="rounded-2xl
                           overflow-hidden
                           bg-white
                           border border-gray-100
                           shadow-sm"
                >

                    <div
                        class="aspect-video
                               bg-gray-200
                               animate-pulse"
                    ></div>

                    <div class="p-5 space-y-3">

                        <div
                            class="h-5
                                   bg-gray-200
                                   rounded
                                   animate-pulse"
                        ></div>

                        <div
                            class="h-4 w-2/3
                                   bg-gray-200
                                   rounded
                                   animate-pulse"
                        ></div>

                    </div>

                </div>

            </div>


            <!-- ===================================================== -->
            <!-- VIDEO GRID -->
            <!-- ===================================================== -->

            <div
                v-else-if="filteredVideos.length"
                class="grid grid-cols-1
                       sm:grid-cols-2
                       lg:grid-cols-3
                       gap-7"
            >

                <article
                    v-for="video in filteredVideos"
                    :key="video.id"
                    class="group bg-white
                           rounded-2xl
                           overflow-hidden
                           border border-gray-100
                           shadow-sm
                           hover:shadow-xl
                           transition duration-300"
                >

                    <!-- Thumbnail -->

                    <div
                        class="relative aspect-video
                               bg-gray-900
                               overflow-hidden
                               cursor-pointer"
                        @click="playVideo(video)"
                    >

                        <!-- Thumbnail image -->

                        <img
                            v-if="video.thumbnail_url"
                            :src="video.thumbnail_url"
                            :alt="video.title"
                            class="w-full h-full
                                   object-cover
                                   transition duration-500
                                   group-hover:scale-105"
                        />

                        <!-- Fallback video -->

                        <video
                            v-else
                            :src="video.video_url"
                            muted
                            preload="metadata"
                            class="w-full h-full
                                   object-cover"
                        />

                        <!-- Overlay -->

                        <div
                            class="absolute inset-0
                                   bg-black/0
                                   group-hover:bg-black/40
                                   transition duration-300
                                   flex items-center
                                   justify-center"
                        >

                            <div
                                class="w-14 h-14
                                       rounded-full
                                       bg-white/95
                                       flex items-center
                                       justify-center
                                       opacity-0
                                       scale-75
                                       group-hover:opacity-100
                                       group-hover:scale-100
                                       transition duration-300
                                       shadow-xl"
                            >
                                <PlayCircleOutlined
                                    class="text-3xl
                                           text-teal-600"
                                />
                            </div>

                        </div>

                        <!-- Duration -->

                        <div
                            v-if="video.duration"
                            class="absolute
                                   bottom-3 right-3
                                   px-2.5 py-1
                                   rounded-md
                                   bg-black/75
                                   text-white
                                   text-xs font-medium
                                   backdrop-blur-sm"
                        >
                            <ClockCircleOutlined class="mr-1" />
                            {{ formatDuration(video.duration) }}
                        </div>

                    </div>


                    <!-- Card body -->

                    <div class="p-5">

                        <div
                            class="flex items-center
                                   gap-2
                                   text-xs
                                   text-gray-400
                                   mb-2"
                        >

                            <CalendarOutlined />

                            {{ formatDate(video.created_at) }}

                        </div>

                        <h3
                            class="text-lg font-bold
                                   text-gray-900
                                   line-clamp-2
                                   group-hover:text-teal-600
                                   transition"
                        >
                            {{ video.title }}
                        </h3>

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

                        <button
                            type="button"
                            class="mt-5
                                   inline-flex
                                   items-center
                                   gap-2
                                   text-sm
                                   font-semibold
                                   text-teal-600
                                   hover:text-teal-700
                                   transition"
                            @click="playVideo(video)"
                        >

                            <PlayCircleOutlined />

                            Watch Video

                        </button>

                    </div>

                </article>

            </div>


            <!-- ===================================================== -->
            <!-- EMPTY STATE -->
            <!-- ===================================================== -->

            <div
                v-else
                class="py-20 text-center"
            >

                <div
                    class="mx-auto mb-5
                           w-20 h-20
                           rounded-full
                           bg-teal-50
                           flex items-center
                           justify-center"
                >

                    <VideoCameraOutlined
                        class="text-3xl
                               text-teal-500"
                    />

                </div>

                <h3
                    class="text-xl
                           font-bold
                           text-gray-900"
                >
                    {{ search
                        ? 'No videos found'
                        : 'No videos available yet'
                    }}
                </h3>

                <p
                    class="mt-2
                           text-gray-500
                           max-w-md
                           mx-auto"
                >
                    {{
                        search
                            ? 'Try searching with another keyword.'
                            : 'Please check back later for new videos and updates.'
                    }}
                </p>

            </div>

        </div>


        <!-- ========================================================= -->
        <!-- VIDEO PLAYER MODAL -->
        <!-- ========================================================= -->

        <a-modal
            v-model:open="playerOpen"
            :footer="null"
            :width="'min(1100px, 95vw)'"
            centered
            destroyOnClose
            @cancel="closePlayer"
        >

            <div
                v-if="selectedVideo"
                class="bg-black rounded-xl overflow-hidden"
            >

                <video
                    :key="selectedVideo.id"
                    :src="selectedVideo.video_url"
                    controls
                    autoplay
                    playsinline
                    class="w-full
                           max-h-[75vh]
                           bg-black"
                ></video>

                <div
                    class="bg-white
                           p-5 sm:p-6"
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
                                class="text-xl sm:text-2xl
                                       font-bold
                                       text-gray-900"
                            >
                                {{ selectedVideo.title }}
                            </h2>

                            <div
                                class="flex
                                       flex-wrap
                                       items-center
                                       gap-4
                                       mt-2
                                       text-sm
                                       text-gray-500"
                            >

                                <span>
                                    <CalendarOutlined class="mr-1" />
                                    {{ formatDate(selectedVideo.created_at) }}
                                </span>

                                <span
                                    v-if="selectedVideo.duration"
                                >
                                    <ClockCircleOutlined class="mr-1" />
                                    {{ formatDuration(selectedVideo.duration) }}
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

    </PageLayout>
</template>