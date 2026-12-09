import { GameApi } from '../api/client'
import { listen } from '../lib/mercure'
import { createGame } from './game'

const game = createGame({
  makeApi: (token) => new GameApi(token),
  storage: window.localStorage,
  listen,
})

export const useGame = () => game
