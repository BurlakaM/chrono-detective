import { describe, expect, it } from 'vitest'
import { layoutLocations } from '../src/lib/layout'
import { SseParser } from '../src/lib/sse'
import { hourOf, hoursBetween } from '../src/lib/time'

describe('time', () => {
  it('lists whole hours of the case day', () => {
    expect(hoursBetween('08:00', '24:00')).toHaveLength(16)
    expect(hoursBetween('08:00', '10:00')).toEqual(['08:00', '09:00'])
  })

  it('maps a time to its hour', () => {
    expect(hourOf('19:30')).toBe('19:00')
  })
})

describe('layout', () => {
  it('keeps known places and spreads unknown ones', () => {
    const points = layoutLocations(['square', 'moon', 'mars'])
    expect(points.square).toEqual({ x: 300, y: 190 })
    expect(points.moon).not.toEqual(points.mars)
  })
})

describe('SseParser', () => {
  it('parses events split across chunks', () => {
    const parser = new SseParser()
    expect(parser.push(': ping\n\nid: 1\nda')).toEqual([])
    expect(parser.push('ta: {"a":1}\n\n')).toEqual([{ id: '1', data: '{"a":1}' }])
  })

  it('joins multi-line data and handles CRLF', () => {
    const events = new SseParser().push('data: a\r\ndata: b\r\n\r\n')
    expect(events).toEqual([{ id: null, data: 'a\nb' }])
  })
})
