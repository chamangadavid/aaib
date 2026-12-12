
<!-- resources/js/Pages/MyAAIB/News/ViewNews.vue -->
<script setup>
import { computed } from 'vue';
import { Modal } from 'ant-design-vue';
import dayjs from 'dayjs';

const props = defineProps({
    open: Boolean,
    news: Object
});

const emit = defineEmits(['update:open']);

const imageUrl = computed(() => {
    return props.news?.image_url || null;
});

const formatDate = (date) => {
    if (!date) return 'N/A';

    const parsedDate = dayjs(date);

    return parsedDate.isValid()
        ? parsedDate.format('MMM D, YYYY')
        : 'N/A';
};

const closeModal = () => {
    emit('update:open', false);
};
</script>

<template>
    <Modal
        :open="open"
        title="View News"
        @cancel="closeModal"
        :footer="null"
        :width="1200"
        :maskClosable="true"
        destroy-on-close
    >
        <div v-if="news" class="space-y-4">

            <!-- News Image -->
            <div
                v-if="imageUrl"
                class="overflow-hidden rounded-lg bg-gray-100"
            >
                <img
                    :src="imageUrl"
                    :alt="news.title || 'News image'"
                    class="w-full h-72 object-cover"
                    @error="(e) => e.target.style.display = 'none'"
                />
            </div>

            <div v-else class="bg-gray-50 rounded-lg p-8 text-center text-gray-400">
                No image available
            </div>

            <!-- Title -->
            <h2 class="text-xl font-bold text-gray-900">
                {{ news.title }}
            </h2>

            <!-- Meta -->
            <div class="flex flex-wrap gap-3 text-sm text-gray-500">
                <span>📅 {{ formatDate(news.date) }}</span>

                <span v-if="news.author">
                    👤 {{ news.author }}
                </span>

                <span v-if="news.read_time">
                    📖 {{ news.read_time }}
                </span>

                <span
                    v-if="news.featured"
                    class="px-2 py-1 bg-green-100 text-green-700 rounded"
                >
                    Featured
                </span>
            </div>

            <!-- Category -->
            <div v-if="news.category">
                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-semibold">
                    {{ news.category }}
                </span>
            </div>

            <!-- Summary -->
            <div
                v-if="news.summary"
                class="text-gray-700 leading-relaxed whitespace-pre-line"
            >
                {{ news.summary }}
            </div>

        </div>

        <div v-else class="py-8 text-center text-gray-500">
            No news information available.
        </div>
    </Modal>
</template>
