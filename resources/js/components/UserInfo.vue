<script setup lang="ts">
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

type Props = {
    user?: User | null; // Izinkan null / undefined
    showEmail?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    user: null,
    showEmail: false,
});

const { getInitials } = useInitials();

// Gunakan optional chaining (?.) agar tidak crash saat user null
const showAvatar = computed(
    () => props.user?.avatar && props.user.avatar !== '',
);
</script>

<template>
    <Avatar class="h-8 w-8 overflow-hidden rounded-lg">
        <AvatarImage v-if="showAvatar" :src="props.user?.avatar!" :alt="props.user?.name ?? 'Tamu'" />
        <AvatarFallback class="rounded-lg text-black dark:text-white">
            {{ props.user?.name ? getInitials(props.user.name) : 'G' }}
        </AvatarFallback>
    </Avatar>

    <div class="grid flex-1 text-left text-sm leading-tight">
        <span class="truncate font-medium">{{ props.user?.name ?? 'Sistem Gerbang' }}</span>
        <span v-if="showEmail && props.user?.email" class="truncate text-xs text-muted-foreground">
            {{ props.user.email }}
        </span>
    </div>
</template>