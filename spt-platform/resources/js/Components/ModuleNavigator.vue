<!-- resources/js/Components/ModuleNavigator.vue -->
<!--
    OneNote-style course navigation: modules ("sections") in the left column,
    the lessons ("pages") of the selected module in the right column.
    Clicking a module only changes which lessons are listed; clicking a lesson
    opens it. Modules unlock in order, finished ones stay open for review.
-->
<script setup>
import { Link } from '@inertiajs/vue3';
import { Circle, CircleCheck, Lock } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    modules: { type: Array, required: true }, // [{ id, number, title, unlocked, completed, lessonCount, passedCount, lessons: [{ id, title, passed, unlocked }] }]
    currentModuleId: { type: Number, required: true },
    currentLessonId: { type: Number, required: true },
});

const selectedId = ref(props.currentModuleId);
watch(() => props.currentModuleId, (id) => { selectedId.value = id; });

const selected = computed(() => props.modules.find((m) => m.id === selectedId.value) ?? props.modules[0]);

const select = (module) => {
    if (module.unlocked) selectedId.value = module.id;
};

const moduleStatus = (module) => {
    if (!module.unlocked) return 'Locked';
    if (module.lessonCount === 0) return 'No lessons yet';
    return `${module.passedCount} of ${module.lessonCount} passed`;
};
</script>

<template>
    <div class="card grid grid-cols-[9.5rem_minmax(0,1fr)] overflow-hidden">
        <!-- Modules -->
        <nav class="border-r border-slate-200 bg-slate-50" aria-label="Modules">
            <ul>
                <li v-for="module in modules" :key="module.id">
                    <button type="button" :aria-current="module.id === selected.id ? 'true' : undefined" :aria-disabled="!module.unlocked || undefined"
                        :title="module.unlocked ? undefined : `Pass every lesson quiz in the earlier modules to unlock Module ${module.number}`"
                        class="flex w-full items-start gap-2 border-l-4 px-3 py-3 text-left"
                        :class="[
                            module.completed ? 'border-green-500' : module.unlocked ? 'border-blue-600' : 'border-slate-300',
                            module.id === selected.id ? 'bg-white' : module.unlocked ? 'hover:bg-slate-100' : 'cursor-not-allowed',
                        ]"
                        @click="select(module)">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1 text-xs font-semibold" :class="module.unlocked ? 'text-slate-600' : 'text-slate-500'">
                                Module {{ module.number }}
                                <CircleCheck v-if="module.completed" :size="14" class="text-green-600" aria-hidden="true" />
                                <Lock v-else-if="!module.unlocked" :size="14" aria-hidden="true" />
                            </span>
                            <span class="mt-0.5 line-clamp-2 block text-sm leading-snug" :class="module.unlocked ? 'font-semibold text-navy-900' : 'text-slate-500'">{{ module.title }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ moduleStatus(module) }}</span>
                        </span>
                    </button>
                </li>
            </ul>
        </nav>

        <!-- Lessons of the selected module -->
        <nav :aria-label="`Lessons in Module ${selected.number}`">
            <p v-if="selected.lessons.length === 0" class="px-4 py-3 text-sm text-slate-500">No lessons in this module yet.</p>
            <ul v-else class="divide-y divide-slate-100">
                <li v-for="item in selected.lessons" :key="item.id">
                    <component :is="item.unlocked ? Link : 'span'" :href="item.unlocked ? `/lessons/${item.id}` : undefined"
                        :aria-current="item.id === currentLessonId ? 'page' : undefined" :aria-disabled="!item.unlocked || undefined"
                        :class="item.id === currentLessonId
                            ? 'bg-blue-50 font-semibold text-blue-800'
                            : item.unlocked ? 'text-slate-700 hover:bg-slate-50' : 'cursor-not-allowed text-slate-500'"
                        class="flex items-start gap-3 px-4 py-3 text-[15px]">
                        <CircleCheck v-if="item.passed" :size="18" class="mt-0.5 shrink-0 text-green-600" aria-hidden="true" />
                        <Circle v-else-if="item.unlocked" :size="18" class="mt-0.5 shrink-0 text-slate-400" aria-hidden="true" />
                        <Lock v-else :size="18" class="mt-0.5 shrink-0 text-slate-400" aria-hidden="true" />
                        <span>
                            {{ item.title }}
                            <span class="sr-only">{{ item.passed ? '(passed)' : item.unlocked ? '(not passed yet)' : '(locked)' }}</span>
                        </span>
                    </component>
                </li>
            </ul>
        </nav>
    </div>
</template>
