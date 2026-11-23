<script setup>
import { computed, reactive, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import SegmentedControl from './SegmentedControl.vue'
import { formatPrice } from '@/utils/format'
import { formatPhone, isValidPhone } from '@/utils/phone'

defineProps({
  total: { type: Number, required: true },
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
        <legend class="eyebrow">Контактні дані</legend>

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
        <legend class="eyebrow">Отримання</legend>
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
        <span class="eyebrow">До сплати</span>
        <p class="checkout__total num">{{ formatPrice(total) }}</p>
      </div>
      <button class="btn btn--primary" type="submit">
        Підтвердити
        <AppIcon name="arrowRight" :size="18" />
      </button>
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
  gap: 6px;
  align-self: flex-start;
  padding: 6px 10px 6px 6px;
  border-radius: 999px;
  font-size: 14px;
  color: var(--text-muted);
}

.checkout__back:hover {
  color: var(--text);
  background: rgb(255 255 255 / 0.06);
}

.checkout__fields {
  flex: 1;
  margin-top: 16px;
}

.checkout__group {
  display: grid;
  gap: 14px;
  margin: 0 0 26px;
  padding: 0;
  border: 0;
}

.checkout__group legend {
  margin-bottom: 14px;
}

.checkout__row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.checkout__note {
  padding: 14px 16px;
  border-radius: 14px;
  font-size: 14px;
  color: var(--text-muted);
  background: rgb(255 255 255 / 0.04);
  border: 1px dashed var(--line-strong);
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
  padding: 12px 14px;
  border-radius: 12px;
  background: rgb(255 255 255 / 0.04);
  border: 1px solid var(--line);
  outline: none;
  resize: vertical;
  transition:
    border-color 0.2s,
    box-shadow 0.3s var(--ease-out);
}

.field input:focus,
.field textarea:focus {
  border-color: rgb(49 182 255 / 0.6);
  box-shadow: 0 0 0 4px rgb(49 182 255 / 0.12);
}

.field--error input {
  border-color: rgb(255 92 122 / 0.7);
  animation: shake 0.4s;
}

.field__error {
  min-height: 0;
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
  margin: 0 -24px -24px;
  padding: 18px 24px 24px;
  background: linear-gradient(transparent, var(--ink-900) 30%);
}

.checkout__total {
  margin-top: 2px;
  font-size: 22px;
  font-weight: 600;
}

.reveal-enter-active,
.reveal-leave-active {
  transition:
    opacity 0.3s,
    transform 0.4s var(--ease-out);
}

.reveal-leave-active {
  position: absolute;
  visibility: hidden;
}

.reveal-enter-from {
  opacity: 0;
  transform: translateY(-8px);
}

@keyframes shake {
  25% {
    transform: translateX(-4px);
  }
  75% {
    transform: translateX(4px);
  }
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
