import { useEffect, useState } from 'react'
import { ApiError } from '../lib/api'
import { connectDevice, currentDevice, disconnectDevice, NoticesBlocked, pushSupport } from '../lib/push'

export type DeviceStatus = 'checking' | 'on' | 'off' | 'blocked' | 'install' | 'unsupported'

function firstStatus(): DeviceStatus {
  const support = pushSupport()
  if (support !== 'ready') return support
  return Notification.permission === 'denied' ? 'blocked' : 'checking'
}

/** Whether this phone or PC receives notices, and how to change it. */
export function useDevice() {
  const [status, setStatus] = useState<DeviceStatus>(firstStatus)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    let active = true
    if (firstStatus() === 'checking') {
      currentDevice().then(
        (device) => active && setStatus(device === null ? 'off' : 'on'),
        () => active && setStatus('off'),
      )
    }
    return () => {
      active = false
    }
  }, [])

  const change = async (action: () => Promise<void>, next: DeviceStatus) => {
    setBusy(true)
    setError(null)
    try {
      await action()
      setStatus(next)
    } catch (failure) {
      if (failure instanceof NoticesBlocked) setStatus(Notification.permission === 'denied' ? 'blocked' : 'off')
      else setError(failure instanceof ApiError ? failure.message : 'No se pudo. Inténtalo otra vez.')
    }
    setBusy(false)
  }

  return {
    status, busy, error,
    connect: (key: string) => change(() => connectDevice(key), 'on'),
    disconnect: () => change(disconnectDevice, 'off'),
  }
}
