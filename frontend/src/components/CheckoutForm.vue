<script setup>
import { computed, reactive, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import SegmentedControl from './SegmentedControl.vue'
import { formatPrice } from '@/utils/format'
import { formatPhone, isValidPhone } from '@/utils/phone'

const props = defineProps({
  total: { type: Number, required: true },
  pending: { type: Boolean, default: false },
  error: { type: String, default: '' },
})

const emit = defineEmits(['back', 'submit'])

const form = reactive({
  name: '',
  phone: '',
  email: '',
  company: '',
  delivery: 'post',
  city: '',
  branch: '',
  comment: '',
})

const deliveryOptions = [
  { value: 'post', label: 'Доставка' },
  { value: 'pickup', label: 'Самовивіз' },
]

const touched = reactive({})
const submitted = ref(false)

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/

const errors = computed(() => {
  const result = {}
  if (form.name.trim().length < 2) result.name = "Вкажіть ім'я"
  if (!isValidPhone(form.phone)) result.phone = 'Формат: +380 XX XXX XX XX'
  if (!EMAIL.test(form.email.trim())) result.email = 'Некоректна адреса'
  if (form.delivery === 'post') {
    if (!form.city.trim()) result.city = 'Вкажіть місто'
    if (!/^\d{1,5}$/.test(form.branch.trim())) result.branch = 'Номер відділення'
  }
  return result
})

const isValid = computed(() => Object.keys(errors.value).length === 0)
const errorOf = (field) => (submitted.value || touched[field] ? errors.value[field] : '')

function onPhoneInput(event) {
  form.phone = formatPhone(event.target.value)
  event.target.value = form.phone
}

const fieldsRoot = ref(null)

function submit() {
  submitted.value = true
  if (props.pending) return
  if (!isValid.value) {
    fieldsRoot.value.querySelector('[aria-invalid="true"]')?.focus()
    return
  }
  emit('submit', {
    ...form,
    name: form.name.trim(),
    email: form.email.trim(),
  })
}
</script>

<template>
  <form class="checkout" novalidate @submit.prevent="submit">
    <button class="checkout__back" type="button" @click="emit('back')">
      <AppIcon name="arrowLeft" :size="16" />
      Кошик
    </button>

    <div ref="fieldsRoot" class="checkout__fields">
      <fieldset class="checkout__group">
        <legend class="label">Контактні дані</legend>

        <label class="field" :class="{ 'field--error': errorOf('name') }">
          <span class="field__label">Ім'я та прізвище</span>
          <input
            v-model="form.name"
            autocomplete="name"
            :aria-invalid="Boolean(errorOf('name'))"
            @blur="touched.name = true"
          />
          <span class="field__error" aria-live="polite">{{ errorOf('name') }}</span>
        </label>

        <div class="checkout__row">
          <label class="field" :class="{ 'field--error': errorOf('phone') }">
            <span class="field__label">Телефон</span>
            <input
              :value="form.phone"
              type="tel"
              inputmode="tel"
              autocomplete="tel"
              placeholder="+380"
              :aria-invalid="Boolean(errorOf('phone'))"
              @input="onPhoneInput"
              @blur="touched.phone = true"
            />
            <span class="field__error" aria-live="polite">{{ errorOf('phone') }}</span>
          </label>

          <label class="field" :class="{ 'field--error': errorOf('email') }">
            <span class="field__label">Email</span>
            <input
              v-model="form.email"
              type="email"
              autocomplete="email"
              :aria-invalid="Boolean(errorOf('email'))"
              @blur="touched.email = true"
            />
            <span class="field__error" aria-live="polite">{{ errorOf('email') }}</span>
          </label>
        </div>

        <label class="field">
          <span class="field__label">Компанія <i>необов'язково</i></span>
          <input v-model="form.company" autocomplete="organization" />
        </label>
      </fieldset>

      <fieldset class="checkout__group">
        <legend class="label">Отримання</legend>
        <SegmentedControl
          v-model="form.delivery"
          :options="deliveryOptions"
          layout="fill"
          label="Спосіб отримання"
        />

        <Transition name="reveal">
          <div v-if="form.delivery === 'post'" class="checkout__row">
            <label class="field" :class="{ 'field--error': errorOf('city') }">
              <span class="field__label">Місто</span>
              <input
                v-model="form.city"
                autocomplete="address-level2"
                :aria-invalid="Boolean(errorOf('city'))"
                @blur="touched.city = true"
              />
              <span class="field__error" aria-live="polite">{{ errorOf('city') }}</span>
            </label>
            <label class="field" :class="{ 'field--error': errorOf('branch') }">
              <span class="field__label">Відділення</span>
              <input
                v-model="form.branch"
                inputmode="numeric"
                :aria-invalid="Boolean(errorOf('branch'))"
                @blur="touched.branch = true"
              />
              <span class="field__error" aria-live="polite">{{ errorOf('branch') }}</span>
            </label>
          </div>
          <p v-else class="checkout__note">Київ, вул. Промислова, 12. Пн–Пт, 9:00–18:00.</p>
        </Transition>

        <label class="field">
          <span class="field__label">Коментар <i>необов'язково</i></span>
          <textarea v-model="form.comment" rows="2" maxlength="300" />
        </label>
      </fieldset>
    </div>

    <div class="checkout__submit">
      <div>
        <span class="label">До сплати</span>
        <p class="checkout__total num">{{ formatPrice(total) }}</p>
      </div>
      <button class="btn btn--primary" type="submit" :disabled="pending" :aria-busy="pending">
        {{ pending ? 'Надсилаємо' : 'Підтвердити' }}
        <AppIcon name="arrowRight" :size="18" />
      </button>
      <p v-if="error" class="checkout__error" role="alert">{{ error }}</p>
    </div>
  </form>
</template>

<style scoped>
.checkout {
  display: flex;
  flex-direction: column;
  min-height: 100%;
}

.checkout__back {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  align-self: flex-start;
  height: 36px;
  margin-top: 8px;
  font-size: 14px;
  color: var(--text-muted);
}

.checkout__back:hover {
  color: var(--signal);
}

.checkout__fields {
  flex: 1;
  margin-top: 12px;
}

.checkout__group {
  display: grid;
  gap: 16px;
  margin: 0 0 28px;
  padding: 0;
  border: 0;
}

.checkout__group legend {
  width: 100%;
  margin-bottom: 16px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--line);
}

.checkout__row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.checkout__note {
  padding: 14px 16px;
  font-size: 14px;
  color: var(--text-muted);
  border-left: 2px solid var(--signal);
  background: var(--surface);
}

.field {
  display: grid;
  gap: 6px;
}

.field__label {
  font-size: 13px;
  color: var(--text-muted);
}

.field__label i {
  font-style: normal;
  color: var(--text-dim);
}

.field input,
.field textarea {
  width: 100%;
  min-width: 0;
  padding: 12px 0;
  background: none;
  border: 0;
  border-bottom: 1px solid var(--line-strong);
  border-radius: 0;
  outline: none;
  resize: vertical;
  transition: border-color 0.2s;
}

.field input:focus,
.field textarea:focus {
  border-bottom-color: var(--signal);
}

.field--error input {
  border-bottom-color: var(--danger);
}

.field__error {
  font-family: var(--font-sans);
  font-size: 12px;
  color: var(--danger);
}

.field__error:empty {
  display: none;
}

.checkout__submit {
  position: sticky;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin: 0 -28px -28px;
  padding: 16px 28px 28px;
  background: var(--bg);
  border-top: 1px solid var(--line);
}

.checkout__submit {
  flex-wrap: wrap;
}

.checkout__error {
  flex-basis: 100%;
  font-size: 13px;
  color: var(--danger);
}

.checkout__total {
  margin-top: 2px;
  font-family: var(--font-display);
  font-size: 22px;
}

.reveal-enter-active {
  transition:
    opacity 0.3s,
    clip-path 0.45s var(--ease-out);
}

.reveal-leave-active {
  position: absolute;
  visibility: hidden;
}

.reveal-enter-from {
  opacity: 0;
  clip-path: inset(0 0 100% 0);
}

@media (max-width: 480px) {
  .checkout__row {
    grid-template-columns: 1fr;
  }

  .checkout__submit {
    margin: 0 -16px -16px;
    padding: 16px;
  }
}
</style>
