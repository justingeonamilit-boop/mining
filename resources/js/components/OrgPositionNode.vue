<script setup>
import { defineProps, defineEmits, computed } from 'vue';

const props = defineProps({
  position: {
    type: Object,
    required: true,
  },
  depth: {
    type: Number,
    default: 0,
  },
});

const emit = defineEmits(['edit', 'delete', 'remove-worker']);

const getInitials = (name) => {
  if (!name) return '??';
  return name
    .split(' ')
    .map(n => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2);
};

const getBoxColor = (name, level) => {
  if (level === 1) return '#1e3a8a'; // President - Dark blue
  if (level === 2) return '#1e3a8a'; // VP - Dark blue
  if (name.toLowerCase().includes('secretary')) return '#0d9488'; // Teal green
  if (name.toLowerCase().includes('treasurer')) return '#ca8a04'; // Gold
  if (name.toLowerCase().includes('auditor')) return '#dc2626'; // Red
  if (name.toLowerCase().includes('director')) return '#94a3b8'; // Light grey for directors
  return '#64748b'; // Default grey
};

const getRoleIcon = (name) => {
  if (name.toLowerCase().includes('secretary')) return '👩'; // Female icon for Secretary
  return '👨'; // Male icon for other roles
};

const isBoardOfDirectors = computed(() => {
  return props.position.name.toLowerCase().includes('vice president') && 
         props.position.children && 
         props.position.children.some(c => c.name.toLowerCase().includes('director'));
});

const directors = computed(() => {
  if (!isBoardOfDirectors.value) return [];
  return props.position.children.filter(c => c.name.toLowerCase().includes('director'));
});

const otherChildren = computed(() => {
  if (!isBoardOfDirectors.value) return props.position.children || [];
  return props.position.children.filter(c => !c.name.toLowerCase().includes('director'));
});
</script>

<template>
  <div class="org-node-wrapper" :style="{ marginLeft: depth > 0 ? '2rem' : '0' }">
    <div class="org-node" :style="{ backgroundColor: getBoxColor(position.name, position.level) }">
      <div class="org-node-header">
        <div class="org-node-icon">{{ getRoleIcon(position.name) }}</div>
        <div class="org-node-title">
          <strong>{{ position.name }}</strong>
          <span class="org-node-level">Level {{ position.level }}</span>
        </div>
        <div class="org-node-actions">
          <button class="quiet-button action-btn" @click="$emit('edit', position)">✏️</button>
          <button class="quiet-button action-btn" @click="$emit('delete', position)">🗑️</button>
        </div>
      </div>
      <div class="org-node-workers">
        <div v-for="worker in position.workers" :key="worker.id" class="org-worker-card">
          <div class="org-worker-avatar">{{ getInitials(worker.name) }}</div>
          <div class="org-worker-info">
            <strong>{{ worker.name }}</strong>
            <small>{{ worker.title || worker.department }}</small>
            <small class="org-worker-id">{{ worker.employee_id }}</small>
          </div>
          <button class="quiet-button danger" @click="$emit('remove-worker', worker, position)">×</button>
        </div>
        <div v-if="!position.workers || position.workers.length === 0" class="org-node-empty">
          <span class="empty-icon">👤</span>
          <span>No workers assigned</span>
        </div>
      </div>
    </div>
    
    <!-- Board of Directors Grid Layout -->
    <div v-if="isBoardOfDirectors" class="org-node-children board-layout">
      <!-- All at same level: Secretary, Treasurer, Auditor, and Board of Directors -->
      <div class="board-content-row">
        <!-- Secretary, Treasurer, Auditor -->
        <div v-if="otherChildren.length > 0" class="officers-row">
          <div v-for="child in otherChildren" :key="child.id" class="officer-node">
            <OrgPositionNode :position="child" :depth="depth + 1" @edit="$emit('edit', $event)" @delete="$emit('delete', $event)" @remove-worker="$emit('remove-worker', $event)" />
          </div>
        </div>
        
        <!-- Board of Directors at same level -->
        <div class="board-of-directors-container">
          <div class="board-header">
            <span class="board-icon">👥</span>
            <span>BOARD OF DIRECTORS ({{ directors.length }} MEMBERS)</span>
          </div>
          <div class="directors-grid">
            <div v-for="director in directors" :key="director.id" class="director-box">
              <div class="director-icon">�</div>
              <strong>{{ director.name }}</strong>
              <div class="director-actions">
                <button class="quiet-button action-btn" @click="$emit('edit', director)">✏️</button>
                <button class="quiet-button action-btn" @click="$emit('delete', director)">🗑️</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Standard tree layout for other cases -->
    <div v-else-if="position.children && position.children.length > 0" class="org-node-children">
      <div v-for="child in position.children" :key="child.id" class="org-node-child">
        <div class="org-connector-line"></div>
        <OrgPositionNode :position="child" :depth="depth + 1" @edit="$emit('edit', $event)" @delete="$emit('delete', $event)" @remove-worker="$emit('remove-worker', $event)" />
      </div>
    </div>
  </div>
</template>

<style scoped>
.org-node-wrapper {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.org-node {
  background: white;
  border: 2px solid #e2e8f0;
  border-radius: 12px;
  padding: 0;
  min-width: 200px;
  max-width: 250px;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
  transition: all 0.2s;
}

.org-node:hover {
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
  transform: translateY(-2px);
}

.org-node-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem;
  color: white;
}

.org-node-icon {
  font-size: 1.5rem;
  line-height: 1;
}

.org-node-title {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.org-node-title strong {
  font-size: 0.9rem;
  font-weight: 700;
  text-transform: uppercase;
}

.org-node-level {
  font-size: 0.7rem;
  opacity: 0.9;
  font-weight: 500;
}

.org-node-actions {
  display: flex;
  gap: 0.25rem;
}

.action-btn {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  font-size: 0.875rem;
  transition: background 0.2s;
}

.action-btn:hover {
  background: rgba(255, 255, 255, 0.3);
}

.org-node-workers {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding: 1rem;
  min-height: 60px;
  background: white;
  border-radius: 0 0 10px 10px;
}

.org-worker-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: #f8fafc;
  padding: 0.75rem;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  position: relative;
  transition: all 0.2s;
}

.org-worker-card:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
}

.org-worker-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 700;
  flex-shrink: 0;
}

.org-worker-info {
  flex: 1;
  min-width: 0;
}

.org-worker-info strong {
  display: block;
  color: #1e293b;
  font-size: 0.8rem;
  font-weight: 600;
  margin-bottom: 0.125rem;
}

.org-worker-info small {
  display: block;
  color: #64748b;
  font-size: 0.7rem;
  margin-bottom: 0.05rem;
}

.org-worker-id {
  color: #94a3b8;
  font-size: 0.65rem;
  font-weight: 500;
}

.org-worker-card .quiet-button.danger {
  position: absolute;
  top: 0.5rem;
  right: 0.5rem;
  padding: 0.25rem 0.5rem;
  font-size: 0.75rem;
  background: #fee2e2;
  color: #dc2626;
  border: 1px solid #fecaca;
  border-radius: 4px;
}

.org-worker-card .quiet-button.danger:hover {
  background: #fecaca;
}

.org-node-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  color: #94a3b8;
  font-size: 0.8rem;
  padding: 1rem;
  text-align: center;
  font-style: italic;
}

.empty-icon {
  font-size: 1.5rem;
  opacity: 0.5;
}

.org-node-children {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  margin-top: 2rem;
  position: relative;
  padding-left: 2rem;
}

.org-node-child {
  position: relative;
  display: flex;
  align-items: flex-start;
}

.org-connector-line {
  position: absolute;
  left: -2rem;
  top: 50%;
  width: 2rem;
  height: 2px;
  background: #cbd5e1;
}

.org-connector-line::before {
  content: '';
  position: absolute;
  left: 0;
  top: -2rem;
  width: 2px;
  height: 2rem;
  background: #cbd5e1;
}

.board-layout {
  flex-direction: column;
  gap: 2rem;
  padding-left: 0;
  align-items: center;
  position: relative;
}

.board-layout::before {
  content: '';
  position: absolute;
  top: 0;
  left: 50%;
  width: 2px;
  height: 2rem;
  background: #1e3a8a;
  transform: translateX(-50%);
}

.board-layout::after {
  content: '';
  position: absolute;
  top: 2rem;
  left: 25%;
  right: 25%;
  height: 2px;
  background: #1e3a8a;
}

.board-content-row {
  display: flex;
  gap: 2rem;
  align-items: flex-start;
  justify-content: center;
  flex-wrap: wrap;
  margin-top: 2rem;
}

.officers-row {
  display: flex;
  gap: 2rem;
  justify-content: center;
  flex-wrap: wrap;
}

.officer-node {
  position: relative;
}

.officer-node::before {
  content: '';
  position: absolute;
  top: -2rem;
  left: 50%;
  width: 2px;
  height: 2rem;
  background: #1e3a8a;
  transform: translateX(-50%);
}

.board-of-directors-container {
  position: relative;
}

.board-of-directors-container::before {
  content: '';
  position: absolute;
  top: -2rem;
  left: 50%;
  width: 2px;
  height: 2rem;
  background: #1e3a8a;
  transform: translateX(-50%);
}

.board-of-directors-container {
  background: #1e3a8a;
  border-radius: 12px;
  padding: 1.5rem;
  min-width: 400px;
  max-width: 500px;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.board-header {
  color: white;
  font-weight: 700;
  font-size: 0.85rem;
  text-align: center;
  margin-bottom: 1rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.board-icon {
  font-size: 1.25rem;
}

.directors-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.75rem;
}

.director-box {
  background: #94a3b8;
  border-radius: 8px;
  padding: 0.75rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  position: relative;
  transition: all 0.2s;
}

.director-box:hover {
  background: #64748b;
  transform: scale(1.05);
}

.director-icon {
  font-size: 1.25rem;
  line-height: 1;
}

.director-box strong {
  color: white;
  font-size: 0.7rem;
  font-weight: 600;
  text-align: center;
  text-transform: uppercase;
}

.director-actions {
  display: flex;
  gap: 0.25rem;
  position: absolute;
  top: 0.25rem;
  right: 0.25rem;
}

.director-actions .action-btn {
  background: rgba(255, 255, 255, 0.3);
  padding: 0.2rem 0.4rem;
  font-size: 0.7rem;
}

.other-children {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}
</style>
